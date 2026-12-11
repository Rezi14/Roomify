<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePemesananRequest;
use App\Http\Requests\Admin\UpdatePemesananRequest;
use App\Models\Fasilitas;
use App\Models\Kamar;
use App\Models\Pemesanan;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\BookingService;
use App\Services\PaymentService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PemesananController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly PaymentService $paymentService
    ) {}

    // Menampilkan daftar pemesanan dengan eager loading, pencarian, filter status, & pagination.
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');

        $pemesanans = Pemesanan::with(['user', 'kamar.tipeKamar', 'fasilitas', 'latestPayment', 'voucher'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('id_pemesanan', $search)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('kamar', fn ($k) => $k->where('nomor_kamar', 'like', "%{$search}%"));
                });
            })
            ->when($status, fn ($q) => $q->where('status_pemesanan', $status))
            ->orderBy('id_pemesanan', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pemesanans.index', compact('pemesanans', 'search', 'status'));
    }

    // Menampilkan formulir untuk membuat pemesanan baru.
    public function create(): View
    {
        $users = User::whereHas('role', fn ($q) => $q->where('nama_role', '!=', 'admin'))
            ->orWhereNull('id_role')
            ->get();

        $kamars = Kamar::with('tipeKamar')
            ->where('status_kamar', 1)
            ->orderBy('nomor_kamar', 'asc')
            ->get();

        $fasilitas = Fasilitas::where('biaya_tambahan', '>', 0)->get();

        return view('admin.pemesanans.create', compact('users', 'kamars', 'fasilitas'));
    }

    // Menyimpan pemesanan baru ke database.
    public function store(StorePemesananRequest $request): RedirectResponse
    {
        try {
            $newUserEmailForReset = null;

            $response = DB::transaction(function () use ($request, &$newUserEmailForReset) {
                $checkIn = (string) $request->input('check_in_date');
                $checkOut = (string) $request->input('check_out_date');
                $kamarId = (int) $request->input('kamar_id');

                $isAvailable = $this->bookingService->isRoomAvailable(
                    kamarId: $kamarId,
                    checkIn: $checkIn,
                    checkOut: $checkOut,
                    lockForUpdate: true
                );

                if (! $isAvailable) {
                    return redirect()->back()
                        ->with('error', 'Kamar sudah terisi pada tanggal yang dipilih! Silakan pilih kamar atau tanggal lain.')
                        ->withInput();
                }

                // Menentukan User ID
                if ($request->input('customer_type') === 'new') {
                    $customerRole = Role::whereIn('nama_role', ['pelanggan', 'customer'])->first();
                    $roleId = $customerRole ? $customerRole->id_role : 2;

                    $newUser = User::create([
                        'name' => $request->input('new_user_name'),
                        'email' => $request->input('new_user_email'),
                        'password' => Hash::make(Str::random(24)),
                        'id_role' => $roleId,
                    ]);
                    $userId = $newUser->id;
                    $newUserEmailForReset = $newUser->email;
                } else {
                    $userId = (int) $request->input('user_id');
                }

                $status = (string) $request->input('status_pemesanan');

                $pemesanan = Pemesanan::create([
                    'user_id' => $userId,
                    'kamar_id' => $kamarId,
                    'check_in_date' => $checkIn,
                    'check_out_date' => $checkOut,
                    'jumlah_tamu' => (int) $request->input('jumlah_tamu'),
                    'total_harga' => $request->input('total_harga'),
                    'status_pemesanan' => $status,
                ]);

                if ($request->filled('fasilitas_tambahan')) {
                    $fasilitasObjs = Fasilitas::whereIn('id_fasilitas', $request->input('fasilitas_tambahan'))->get();
                    $pivotData = [];
                    foreach ($fasilitasObjs as $f) {
                        $pivotData[$f->id_fasilitas] = [
                            'jumlah' => 1,
                            'total_harga_fasilitas' => $f->biaya_tambahan,
                        ];
                    }

                    if (! empty($pivotData)) {
                        $pemesanan->fasilitas()->attach($pivotData);
                    }
                }

                // Catat transaksi pembayaran sesuai status awal
                $this->paymentService->createForBooking($pemesanan, 'manual');
                if (in_array($status, [BookingStatus::CONFIRMED->value, BookingStatus::CHECKED_IN->value, BookingStatus::PAID->value], true)) {
                    $this->paymentService->markAsPaid($pemesanan, ['created_by_admin' => true]);
                }

                return redirect()->route('admin.pemesanans.index')
                    ->with('success', 'Pemesanan berhasil ditambahkan!');
            });

            // Kirim link atur password untuk pelanggan baru (di luar transaksi agar tidak menggagalkan penyimpanan)
            if ($newUserEmailForReset !== null) {
                try {
                    Password::sendResetLink(['email' => $newUserEmailForReset]);
                } catch (\Throwable) {
                    // Abaikan jika mailer lokal belum dikonfigurasi
                }
            }

            return $response;
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menyimpan: ' . $e->getMessage())->withInput();
        }
    }

    // Menampilkan detail pemesanan tertentu.
    public function show(Pemesanan $pemesanan): View
    {
        $pemesanan->load(['user', 'kamar.tipeKamar', 'fasilitas', 'latestPayment']);
        return view('admin.pemesanans.show', compact('pemesanan'));
    }

    // Menampilkan formulir untuk mengedit pemesanan.
    public function edit(Pemesanan $pemesanan): View
    {
        $users = User::all();
        $kamars = Kamar::with('tipeKamar')->where('status_kamar', 1)->get();
        $fasilitas = Fasilitas::where('biaya_tambahan', '>', 0)->get();
        $selectedFasilitas = $pemesanan->fasilitas->pluck('id_fasilitas')->toArray();

        return view('admin.pemesanans.edit', compact('pemesanan', 'users', 'kamars', 'fasilitas', 'selectedFasilitas'));
    }

    // Memperbarui pemesanan di database.
    public function update(UpdatePemesananRequest $request, Pemesanan $pemesanan): RedirectResponse
    {
        try {
            return DB::transaction(function () use ($request, $pemesanan) {
                $checkIn = (string) $request->input('check_in_date');
                $checkOut = (string) $request->input('check_out_date');
                $kamarId = (int) $request->input('kamar_id');

                $isAvailable = $this->bookingService->isRoomAvailable(
                    kamarId: $kamarId,
                    checkIn: $checkIn,
                    checkOut: $checkOut,
                    excludeBookingId: $pemesanan->id_pemesanan,
                    lockForUpdate: true
                );

                if (! $isAvailable) {
                    return redirect()->back()
                        ->with('error', 'Gagal update: Kamar sudah terisi pada tanggal tersebut.')
                        ->withInput();
                }

                $kamar = Kamar::with('tipeKamar')->findOrFail($kamarId);
                $selectedFasilitasIds = $request->input('fasilitas_tambahan', []);
                $pricing = $this->bookingService->calculatePricing($kamar, $checkIn, $checkOut, $selectedFasilitasIds);

                $finalTotalHarga = $request->filled('total_harga')
                    ? (float) $request->input('total_harga')
                    : $pricing['total_harga'];

                $pemesanan->update([
                    'user_id' => (int) $request->input('user_id'),
                    'kamar_id' => $kamarId,
                    'check_in_date' => $checkIn,
                    'check_out_date' => $checkOut,
                    'jumlah_tamu' => (int) $request->input('jumlah_tamu'),
                    'total_harga' => $finalTotalHarga,
                    'status_pemesanan' => (string) $request->input('status_pemesanan'),
                ]);

                $pemesanan->fasilitas()->sync($pricing['fasilitas_pivot']);

                return redirect()->route('admin.pemesanans.index')
                    ->with('success', 'Pemesanan berhasil diperbarui!');
            });
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage())->withInput();
        }
    }

    public function confirm(Pemesanan $pemesanan): RedirectResponse
    {
        if ($pemesanan->status_pemesanan === BookingStatus::PENDING->value) {
            $this->paymentService->markAsPaid($pemesanan, ['confirmed_by_admin' => true]);
            ActivityLogger::log('booking.confirmed', "Pemesanan #{$pemesanan->id_pemesanan} dikonfirmasi oleh staff.", $pemesanan);

            return redirect()->back()->with('success', 'Pemesanan dikonfirmasi!');
        }

        return redirect()->back()->with('error', 'Hanya status Pending yang bisa dikonfirmasi.');
    }

    public function checkIn(Pemesanan $pemesanan): RedirectResponse
    {
        if ($pemesanan->status_pemesanan === BookingStatus::CONFIRMED->value) {
            $pemesanan->update(['status_pemesanan' => BookingStatus::CHECKED_IN->value]);
            ActivityLogger::log('booking.checked_in', "Tamu pemesanan #{$pemesanan->id_pemesanan} melakukan Check-In.", $pemesanan);

            return redirect()->back()->with('success', 'Tamu berhasil Check-In!');
        }

        return redirect()->back()->with('error', 'Harus Confirmed sebelum Check-In.');
    }

    // Mengubah status pemesanan menjadi 'paid' saat tamu check-out.
    public function checkout(Pemesanan $pemesanan): RedirectResponse
    {
        try {
            if ($pemesanan->status_pemesanan === BookingStatus::CHECKED_IN->value) {
                $pemesanan->check_out_date = Carbon::now();
                $pemesanan->status_pemesanan = BookingStatus::PAID->value;
                $pemesanan->save();

                ActivityLogger::log('booking.checked_out', "Tamu pemesanan #{$pemesanan->id_pemesanan} melakukan Check-Out (Selesai).", $pemesanan);

                return redirect()->route('admin.dashboard')
                    ->with('success', 'Check out berhasil. Transaksi selesai.');
            }

            return redirect()->back()->with('error', 'Pemesanan belum Check-In.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    // Menampilkan Riwayat pemesanan
    public function riwayat(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));

        $riwayatPemesanan = Pemesanan::with(['user', 'kamar.tipeKamar', 'latestPayment'])
            ->whereIn('status_pemesanan', BookingStatus::historyStatuses())
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('id_pemesanan', $search)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('kamar', fn ($k) => $k->where('nomor_kamar', 'like', "%{$search}%"));
                });
            })
            ->orderBy('updated_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('admin.riwayat.pemesanan', compact('riwayatPemesanan', 'search'));
    }

    // Menampilkan Detail Riwayat Pemesanan
    public function detailRiwayat($id): View|RedirectResponse
    {
        $pemesanan = Pemesanan::with(['user', 'kamar.tipeKamar', 'fasilitas', 'latestPayment'])->findOrFail($id);
        if (! in_array($pemesanan->status_pemesanan, BookingStatus::historyStatuses(), true)) {
            return redirect()->route('admin.pemesanans.index')->with('error', 'Bukan data riwayat.');
        }

        return view('admin.riwayat.detail', compact('pemesanan'));
    }

    // Menghapus Pemesanan
    public function destroy(Pemesanan $pemesanan): RedirectResponse
    {
        try {
            if ($pemesanan->status_pemesanan === BookingStatus::PAID->value) {
                return redirect()->back()->with('error', 'Transaksi lunas (Paid) tidak boleh dihapus demi arsip keuangan.');
            }

            if (in_array($pemesanan->status_pemesanan, [BookingStatus::CONFIRMED->value, BookingStatus::CHECKED_IN->value], true)) {
                $today = Carbon::now()->startOfDay();
                $checkOut = Carbon::parse($pemesanan->check_out_date)->startOfDay();

                if ($today->lt($checkOut)) {
                    return redirect()->back()->with('error', 'Pesanan sedang berjalan/aktif. Lakukan Checkout atau Cancel terlebih dahulu.');
                }
            }

            $pemesanan->fasilitas()->detach();
            $pemesanan->delete();

            return redirect()->route('admin.pemesanans.index')
                ->with('success', 'Data pemesanan berhasil dihapus.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal hapus: ' . $e->getMessage());
        }
    }
}
