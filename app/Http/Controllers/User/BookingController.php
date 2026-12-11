<?php

namespace App\Http\Controllers\User;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Fasilitas;
use App\Models\Kamar;
use App\Models\Pemesanan;
use App\Models\Review;
use App\Services\BookingService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly PaymentService $paymentService
    ) {}

    public function showBookingForm(Kamar $kamar): View|RedirectResponse
    {
        $pendingBooking = Pemesanan::where('user_id', Auth::id())
            ->where('status_pemesanan', BookingStatus::PENDING->value)
            ->first();

        if ($pendingBooking && ! $pendingBooking->checkAndCancelIfExpired()) {
            return redirect()->route('booking.payment', $pendingBooking->id_pemesanan)
                ->with('error', 'Anda masih memiliki pesanan yang belum diselesaikan.');
        }

        if (! $kamar->status_kamar) {
            return redirect()->route('dashboard')
                ->with('error', 'Kamar yang dipilih sedang tidak tersedia.');
        }

        $kamar->load(['tipeKamar.fotos', 'tipeKamar.reviews.user']);
        $maxTamu = $kamar->tipeKamar->kapasitas;
        $fasilitasTersedia = Fasilitas::where('biaya_tambahan', '>', 0)->get();

        return view('user.booking', compact('kamar', 'fasilitasTersedia', 'maxTamu'));
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $pendingBooking = Pemesanan::where('user_id', Auth::id())
            ->where('status_pemesanan', BookingStatus::PENDING->value)
            ->first();

        if ($pendingBooking && ! $pendingBooking->checkAndCancelIfExpired()) {
            return redirect()->route('booking.payment', $pendingBooking->id_pemesanan)
                ->with('error', 'Selesaikan pembayaran transaksi sebelumnya.');
        }

        $checkIn = (string) $request->input('check_in_date');
        $checkOut = (string) $request->input('check_out_date');
        $voucherCode = $request->filled('voucher_code') ? trim((string) $request->input('voucher_code')) : null;

        try {
            return DB::transaction(function () use ($request, $checkIn, $checkOut, $voucherCode) {
                $kamarId = (int) $request->input('kamar_id');

                $isAvailable = $this->bookingService->isRoomAvailable(
                    kamarId: $kamarId,
                    checkIn: $checkIn,
                    checkOut: $checkOut,
                    lockForUpdate: true
                );

                if (! $isAvailable) {
                    return back()
                        ->with('error', 'Maaf, kamar tidak tersedia pada tanggal yang dipilih.')
                        ->withInput();
                }

                $kamar = Kamar::with('tipeKamar')->findOrFail($kamarId);
                $pricing = $this->bookingService->calculatePricing(
                    kamar: $kamar,
                    checkIn: $checkIn,
                    checkOut: $checkOut,
                    fasilitasIds: $request->input('fasilitas_ids', []),
                    fasilitasQty: $request->input('fasilitas_qty', []),
                    voucherCode: $voucherCode
                );

                if ($voucherCode !== null && $pricing['voucher'] === null) {
                    return back()
                        ->withErrors(['voucher_code' => 'Kode voucher tidak valid, sudah habis, atau tidak memenuhi minimal transaksi.'])
                        ->withInput();
                }

                $pemesanan = Pemesanan::create([
                    'user_id' => Auth::id(),
                    'kamar_id' => $kamar->id_kamar,
                    'voucher_id' => $pricing['voucher']?->id_voucher,
                    'check_in_date' => $checkIn,
                    'check_out_date' => $checkOut,
                    'jumlah_tamu' => (int) $request->input('jumlah_tamu'),
                    'total_harga' => $pricing['total_harga'],
                    'diskon' => $pricing['diskon'],
                    'status_pemesanan' => BookingStatus::PENDING->value,
                ]);

                if ($pricing['voucher'] !== null) {
                    $pricing['voucher']->increment('terpakai');
                }

                if (! empty($pricing['fasilitas_pivot'])) {
                    $pemesanan->fasilitas()->attach($pricing['fasilitas_pivot']);
                }

                $this->paymentService->createForBooking($pemesanan);

                return redirect()->route('booking.payment', $pemesanan->id_pemesanan)
                    ->with('success', 'Pesanan berhasil dibuat! Silakan bayar.');
            });
        } catch (\Throwable $e) {
            return back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage())->withInput();
        }
    }

    public function showPayment($id): View|RedirectResponse
    {
        $pemesanan = Pemesanan::with(['kamar.tipeKamar', 'latestPayment', 'voucher'])->findOrFail($id);

        if ($pemesanan->user_id !== Auth::id()) {
            abort(403);
        }

        if ($pemesanan->status_pemesanan !== BookingStatus::PENDING->value) {
            return redirect()->route('dashboard');
        }

        if ($pemesanan->checkAndCancelIfExpired()) {
            return redirect()->route('dashboard')->with('error', 'Waktu pembayaran telah habis.');
        }

        $payment = $this->paymentService->getOrCreatePendingPayment($pemesanan);
        $expiryMinutes = (int) config('payment.expiry_minutes', 10);
        $batasWaktu = $payment->expired_at ?? Carbon::parse($pemesanan->created_at)->addMinutes($expiryMinutes);

        return view('user.payment', compact('pemesanan', 'payment', 'batasWaktu'));
    }

    public function checkPaymentStatus($id): JsonResponse
    {
        $pemesanan = Pemesanan::findOrFail($id);

        if ($pemesanan->user_id !== Auth::id()) {
            abort(403);
        }

        if ($pemesanan->status_pemesanan === BookingStatus::CONFIRMED->value) {
            return response()->json(['status' => 'success']);
        }

        if ($pemesanan->checkAndCancelIfExpired()) {
            return response()->json(['status' => 'expired']);
        }

        if ($pemesanan->status_pemesanan === BookingStatus::CANCELLED->value) {
            return response()->json(['status' => 'expired']);
        }

        return response()->json(['status' => 'pending']);
    }

    public function cancelBooking($id): RedirectResponse
    {
        $pemesanan = Pemesanan::findOrFail($id);

        if ($pemesanan->user_id !== Auth::id()) {
            abort(403);
        }

        if ($pemesanan->status_pemesanan === BookingStatus::PENDING->value) {
            $this->paymentService->cancelPayment($pemesanan);
            return redirect()->route('dashboard')->with('success', 'Pesanan dibatalkan.');
        }

        return back();
    }

    public function detail($id): View
    {
        $pemesanan = Pemesanan::with(['kamar.tipeKamar.fasilitas', 'user', 'fasilitas', 'latestPayment', 'voucher', 'review'])
            ->findOrFail($id);

        if (Auth::id() !== $pemesanan->user_id) {
            abort(403, 'ANDA TIDAK MEMILIKI AKSES KE HALAMAN INI.');
        }

        return view('user.pages.order-detail', compact('pemesanan'));
    }

    public function invoice($id): View
    {
        $pemesanan = Pemesanan::with(['kamar.tipeKamar', 'user', 'fasilitas', 'latestPayment', 'voucher'])
            ->findOrFail($id);

        if (Auth::id() !== $pemesanan->user_id && ! Auth::user()?->hasRole('admin') && ! Auth::user()?->hasRole('resepsionis')) {
            abort(403, 'ANDA TIDAK MEMILIKI AKSES KE INVOICE INI.');
        }

        return view('user.pages.invoice', compact('pemesanan'));
    }

    public function storeReview(Request $request, $id): RedirectResponse
    {
        $pemesanan = Pemesanan::with(['kamar', 'review'])->findOrFail($id);

        if ($pemesanan->user_id !== Auth::id()) {
            abort(403);
        }

        if (! in_array($pemesanan->status_pemesanan, [BookingStatus::PAID->value, BookingStatus::CHECKED_OUT->value], true)) {
            return back()->with('error', 'Ulasan hanya dapat diberikan setelah masa inap selesai.');
        }

        if ($pemesanan->review) {
            return back()->with('error', 'Anda sudah memberikan ulasan untuk pesanan ini.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['nullable', 'string', 'max:1000'],
        ]);

        Review::create([
            'user_id' => Auth::id(),
            'id_pemesanan' => $pemesanan->id_pemesanan,
            'id_tipe_kamar' => $pemesanan->kamar->id_tipe_kamar,
            'rating' => (int) $validated['rating'],
            'komentar' => $validated['komentar'] ?? null,
        ]);

        return back()->with('success', 'Terima kasih! Ulasan Anda berhasil dikirim.');
    }

    public function simulatePaymentSuccess($id): RedirectResponse
    {
        abort_unless(config('payment.driver', 'simulation') === 'simulation', 403, 'Mode simulasi pembayaran tidak aktif.');

        $pemesanan = Pemesanan::with(['kamar', 'user'])->findOrFail($id);

        if ($pemesanan->user_id !== Auth::id()) {
            abort(403);
        }

        if ($pemesanan->checkAndCancelIfExpired()) {
            return redirect()->route('dashboard')->with('error', 'Waktu pembayaran telah habis.');
        }

        if ($pemesanan->status_pemesanan === BookingStatus::PENDING->value) {
            $this->paymentService->markAsPaid($pemesanan, ['simulated_by_user_id' => Auth::id()]);

            return redirect()->route('dashboard')
                ->with('success', 'Pembayaran Berhasil! Kamar Berhasil Dipesan.');
        }

        return redirect()->route('dashboard')
            ->with('error', 'Pesanan tidak valid atau sudah diproses sebelumnya.');
    }
}
