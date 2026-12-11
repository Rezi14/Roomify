<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Pemesanan;
use App\Notifications\BookingConfirmedNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    /**
     * Membuat record pembayaran baru untuk sebuah pemesanan.
     * Struktur order_code dan kolom kompatibel dengan Midtrans Snap/Core API.
     */
    public function createForBooking(Pemesanan $pemesanan, string $method = 'qris'): Payment
    {
        $expiryMinutes = (int) config('payment.expiry_minutes', 10);
        $driver = (string) config('payment.driver', 'simulation');

        return Payment::create([
            'id_pemesanan' => $pemesanan->id_pemesanan,
            'order_code' => $this->generateOrderCode($pemesanan),
            'provider' => $driver,
            'payment_method' => $method,
            'amount' => $pemesanan->total_harga,
            'status' => PaymentStatus::PENDING->value,
            'expired_at' => Carbon::parse($pemesanan->created_at ?? now())->addMinutes($expiryMinutes),
        ]);
    }

    /**
     * Mengambil pembayaran pending terakhir atau membuat baru jika belum ada.
     */
    public function getOrCreatePendingPayment(Pemesanan $pemesanan): Payment
    {
        $existing = $pemesanan->payments()
            ->where('status', PaymentStatus::PENDING->value)
            ->latest('id_payment')
            ->first();

        return $existing ?? $this->createForBooking($pemesanan);
    }

    /**
     * Menandai pembayaran sebagai lunas dan mengonfirmasi pemesanan secara atomik.
     *
     * @param  array<string, mixed>  $payload
     */
    public function markAsPaid(Pemesanan $pemesanan, array $payload = [], ?string $externalTransactionId = null): Payment
    {
        return DB::transaction(function () use ($pemesanan, $payload, $externalTransactionId) {
            $payment = $this->getOrCreatePendingPayment($pemesanan);

            $payment->update([
                'status' => PaymentStatus::PAID->value,
                'external_transaction_id' => $externalTransactionId ?? $payment->external_transaction_id ?? ('SIM-' . Str::upper(Str::random(10))),
                'payload' => ! empty($payload) ? $payload : ['mode' => config('payment.driver', 'simulation')],
                'paid_at' => Carbon::now(),
            ]);

            if ($pemesanan->status_pemesanan === BookingStatus::PENDING->value) {
                $pemesanan->update(['status_pemesanan' => BookingStatus::CONFIRMED->value]);
            }

            ActivityLogger::log(
                action: 'payment.paid',
                description: "Pembayaran {$payment->order_code} untuk pemesanan #{$pemesanan->id_pemesanan} berhasil dikonfirmasi.",
                subject: $pemesanan,
                properties: ['order_code' => $payment->order_code, 'amount' => (float) $payment->amount]
            );

            try {
                if ($pemesanan->user) {
                    $pemesanan->user->notify(new BookingConfirmedNotification($pemesanan));
                }
            } catch (\Throwable) {
                // Abaikan error pengiriman email agar transaksi tidak terganggu
            }

            return $payment->fresh();
        });
    }

    /**
     * Membatalkan pembayaran pending beserta pemesanannya.
     */
    public function cancelPayment(Pemesanan $pemesanan, PaymentStatus $paymentStatus = PaymentStatus::CANCELLED): void
    {
        DB::transaction(function () use ($pemesanan, $paymentStatus) {
            $pemesanan->payments()
                ->where('status', PaymentStatus::PENDING->value)
                ->update(['status' => $paymentStatus->value]);

            if ($pemesanan->status_pemesanan === BookingStatus::PENDING->value) {
                $pemesanan->update(['status_pemesanan' => BookingStatus::CANCELLED->value]);
            }
        });
    }

    /**
     * Verifikasi signature & proses webhook Midtrans (siap pakai saat MIDTRANS_SERVER_KEY diisi).
     *
     * @param  array<string, mixed>  $payload
     */
    public function handleMidtransWebhook(array $payload): bool
    {
        $serverKey = (string) config('payment.midtrans.server_key', '');
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');

        if ($serverKey === '' || $orderId === '' || $signatureKey === '') {
            return false;
        }

        $expectedSignature = hash('sha512', $orderId . $statusCode . $grossAmount . $serverKey);
        if (! hash_equals($expectedSignature, $signatureKey)) {
            return false;
        }

        $payment = Payment::with('pemesanan')->where('order_code', $orderId)->first();
        if (! $payment || ! $payment->pemesanan) {
            return false;
        }

        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');

        if (in_array($transactionStatus, ['settlement', 'capture'], true) && $fraudStatus === 'accept') {
            $this->markAsPaid($payment->pemesanan, $payload, (string) ($payload['transaction_id'] ?? null));
            return true;
        }

        if ($transactionStatus === 'expire') {
            $this->cancelPayment($payment->pemesanan, PaymentStatus::EXPIRED);
            return true;
        }

        if (in_array($transactionStatus, ['cancel', 'deny'], true)) {
            $this->cancelPayment($payment->pemesanan, PaymentStatus::CANCELLED);
            return true;
        }

        return true;
    }

    private function generateOrderCode(Pemesanan $pemesanan): string
    {
        return sprintf(
            'RMF-%s-%04d-%s',
            Carbon::now()->format('Ymd'),
            $pemesanan->id_pemesanan,
            Str::upper(Str::random(4))
        );
    }
}
