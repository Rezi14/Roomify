<?php

namespace App\Http\Controllers\Admin;

use App\Enums\BookingStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Kamar;
use App\Models\Pemesanan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardAdminController extends Controller
{
    public function index(): View
    {
        $totalKamar = Kamar::count();
        $activeKamars = Kamar::where('status_kamar', true)->count();
        $totalPemesanan = Pemesanan::count();
        $totalPengguna = User::whereHas('role', fn ($q) => $q->whereIn('nama_role', ['pelanggan', 'customer']))->count();
        $unreadMessagesCount = ContactMessage::where('status', 'unread')->count();

        $pelangganCheckin = Pemesanan::with(['user', 'kamar.tipeKamar', 'fasilitas'])
            ->where('status_pemesanan', BookingStatus::CHECKED_IN->value)
            ->orderBy('id_pemesanan', 'desc')
            ->get();

        // Analitik Pendapatan (Confirmed, Checked-in, Paid)
        $revenueStatuses = [
            BookingStatus::CONFIRMED->value,
            BookingStatus::CHECKED_IN->value,
            BookingStatus::CHECKED_OUT->value,
            BookingStatus::PAID->value,
        ];

        $totalPendapatan = (float) Pemesanan::whereIn('status_pemesanan', $revenueStatuses)->sum('total_harga');
        $pendapatanBulanIni = (float) Pemesanan::whereIn('status_pemesanan', $revenueStatuses)
            ->whereBetween('created_at', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->sum('total_harga');

        // Tingkat Okupansi Hari Ini
        $occupiedToday = $pelangganCheckin->pluck('kamar_id')->unique()->count();
        $occupancyRate = $activeKamars > 0 ? round(($occupiedToday / $activeKamars) * 100, 1) : 0.0;

        // Grafik Pendapatan 6 Bulan Terakhir (kompatibel SQLite & MySQL)
        $monthlyRevenueLabels = [];
        $monthlyRevenueData = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            $monthlyRevenueLabels[] = $month->translatedFormat('M Y');
            $monthlyRevenueData[] = (float) Pemesanan::whereIn('status_pemesanan', $revenueStatuses)
                ->whereBetween('created_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->sum('total_harga');
        }

        return view('Admin.dashboard', compact(
            'totalKamar',
            'totalPemesanan',
            'totalPengguna',
            'pelangganCheckin',
            'totalPendapatan',
            'pendapatanBulanIni',
            'occupancyRate',
            'unreadMessagesCount',
            'monthlyRevenueLabels',
            'monthlyRevenueData'
        ));
    }

    /**
     * Export laporan transaksi & pendapatan ke format CSV (siap dibuka di Excel).
     */
    public function exportReport(Request $request): StreamedResponse
    {
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $query = Pemesanan::with(['user', 'kamar.tipeKamar', 'voucher', 'latestPayment'])
            ->orderBy('created_at', 'desc');

        if ($startDate) {
            $query->whereDate('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->whereDate('created_at', '<=', $endDate);
        }

        $rows = $query->get();
        $filename = 'laporan-roomify-' . Carbon::now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM agar Excel membaca karakter dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID Pemesanan',
                'Tanggal Dibuat',
                'Pelanggan',
                'Email',
                'Nomor Kamar',
                'Tipe Kamar',
                'Check-In',
                'Check-Out',
                'Jumlah Tamu',
                'Kode Voucher',
                'Diskon',
                'Total Harga',
                'Status Pemesanan',
                'Kode Pembayaran',
                'Status Pembayaran',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->id_pemesanan,
                    $row->created_at?->format('Y-m-d H:i:s'),
                    $row->user->name ?? '-',
                    $row->user->email ?? '-',
                    $row->kamar->nomor_kamar ?? '-',
                    $row->kamar->tipeKamar->nama_tipe_kamar ?? '-',
                    $row->check_in_date?->format('Y-m-d'),
                    $row->check_out_date?->format('Y-m-d'),
                    $row->jumlah_tamu,
                    $row->voucher->kode ?? '-',
                    (float) $row->diskon,
                    (float) $row->total_harga,
                    $row->status_pemesanan,
                    $row->latestPayment->order_code ?? '-',
                    $row->latestPayment->status ?? '-',
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
