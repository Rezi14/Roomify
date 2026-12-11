<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\PaymentStatus;
use App\Models\Fasilitas;
use App\Models\Kamar;
use App\Models\Pemesanan;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BookingService
{
    /**
     * Mengecek apakah kamar tersedia pada rentang tanggal check-in dan check-out.
     * Hanya status aktif (pending, confirmed, checked_in) yang memblokir tanggal.
     */
    public function isRoomAvailable(
        int $kamarId,
        string $checkIn,
        string $checkOut,
        ?int $excludeBookingId = null,
        bool $lockForUpdate = false
    ): bool {
        $query = Pemesanan::where('kamar_id', $kamarId)
            ->whereIn('status_pemesanan', BookingStatus::blockingStatuses())
            ->where(function ($q) use ($checkIn, $checkOut) {
                $q->where('check_in_date', '<', $checkOut)
                    ->where('check_out_date', '>', $checkIn);
            });

        if ($excludeBookingId !== null) {
            $query->where('id_pemesanan', '!=', $excludeBookingId);
        }

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        return ! $query->exists();
    }

    /**
     * Menghitung durasi menginap, subtotal, diskon voucher, total akhir, dan data pivot fasilitas.
     *
     * @param  array<int, int|string>  $fasilitasIds
     * @param  array<int|string, int|string>  $fasilitasQty
     * @return array{
     *     durasi: int,
     *     subtotal: float,
     *     diskon: float,
     *     total_harga: float,
     *     voucher: ?Voucher,
     *     fasilitas_pivot: array<int, array{jumlah: int, total_harga_fasilitas: float}>
     * }
     */
    public function calculatePricing(
        Kamar $kamar,
        string $checkIn,
        string $checkOut,
        array $fasilitasIds = [],
        array $fasilitasQty = [],
        ?string $voucherCode = null
    ): array {
        $kamar->loadMissing('tipeKamar');

        $in = Carbon::parse($checkIn)->startOfDay();
        $out = Carbon::parse($checkOut)->startOfDay();
        $durasi = max(1, (int) $in->diffInDays($out));

        $subtotal = (float) $kamar->tipeKamar->harga_per_malam * $durasi;
        $fasilitasPivot = [];

        if (! empty($fasilitasIds)) {
            $fasilitasList = Fasilitas::whereIn('id_fasilitas', $fasilitasIds)->get();

            foreach ($fasilitasList as $fasilitas) {
                $qty = max(1, (int) ($fasilitasQty[$fasilitas->id_fasilitas] ?? 1));
                $biayaTotal = (float) $fasilitas->biaya_tambahan * $qty;
                $subtotal += $biayaTotal;
                $fasilitasPivot[$fasilitas->id_fasilitas] = [
                    'jumlah' => $qty,
                    'total_harga_fasilitas' => $biayaTotal,
                ];
            }
        }

        $voucher = null;
        $diskon = 0.0;

        if ($voucherCode !== null && trim($voucherCode) !== '') {
            $found = Voucher::whereRaw('UPPER(kode) = ?', [strtoupper(trim($voucherCode))])->first();
            if ($found && $found->isValidForAmount($subtotal)) {
                $voucher = $found;
                $diskon = $found->calculateDiscount($subtotal);
            }
        }

        $totalHarga = max(0.0, round($subtotal - $diskon, 2));

        return [
            'durasi' => $durasi,
            'subtotal' => $subtotal,
            'diskon' => $diskon,
            'total_harga' => $totalHarga,
            'voucher' => $voucher,
            'fasilitas_pivot' => $fasilitasPivot,
        ];
    }

    /**
     * Membatalkan seluruh pesanan pending yang sudah melewati batas waktu pembayaran.
     * Tidak mengubah status_kamar fisik agar kamar dalam maintenance tidak ikut berubah.
     */
    public function cancelExpiredPendingBookings(): int
    {
        $expiryMinutes = (int) config('payment.expiry_minutes', 10);
        $cutoff = Carbon::now()->subMinutes($expiryMinutes);

        $expiredBookings = Pemesanan::where('status_pemesanan', BookingStatus::PENDING->value)
            ->where('created_at', '<', $cutoff)
            ->get();

        $cancelledCount = 0;

        foreach ($expiredBookings as $booking) {
            DB::transaction(function () use ($booking, &$cancelledCount) {
                $booking->update(['status_pemesanan' => BookingStatus::CANCELLED->value]);

                $booking->payments()
                    ->where('status', PaymentStatus::PENDING->value)
                    ->update(['status' => PaymentStatus::EXPIRED->value]);

                $cancelledCount++;
            });
        }

        return $cancelledCount;
    }
}
