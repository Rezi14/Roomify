@extends('layouts.admin.app')

@section('title', 'Dashboard Admin - Roomify')

@section('content')
    <div class="container-fluid px-0">
        {{-- Alert Pesan Sukses/Error --}}
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show text-center" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show text-center" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        {{-- Kartu Selamat Datang --}}
        <div class="card p-4 mb-4 card-welcome w-100">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h2 class="card-title mb-2">Selamat Datang, {{ Auth::user()->name }}!</h2>
                    <p class="card-text fs-5 mb-0">Panel Kontrol Administrasi Hotel Roomify.</p>
                </div>
                @if (Auth::user()?->hasRole('admin'))
                    <a href="{{ route('admin.laporan.export') }}" class="btn btn-success">
                        <i class="fas fa-file-csv me-2"></i> Export Laporan CSV
                    </a>
                @endif
            </div>
        </div>

        {{-- Bagian Statistik Admin --}}
        <div class="row g-4 mb-4 mx-0">
            <div class="col-lg-3 col-md-6 col-12">
                <div class="card card-admin-stats h-100">
                    <div class="card-body">
                        <h5>Total Kamar</h5>
                        <p class="fs-3 fw-bold mb-0">{{ $totalKamar ?? 0 }}</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 col-12">
                <div class="card card-admin-stats h-100">
                    <div class="card-body">
                        <h5>Okupansi Hari Ini</h5>
                        <p class="fs-3 fw-bold mb-0">{{ $occupancyRate ?? 0 }}%</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 col-12">
                <div class="card card-admin-stats h-100">
                    <div class="card-body">
                        <h5>Pendapatan Bulan Ini</h5>
                        <p class="fs-4 fw-bold mb-0">Rp {{ number_format($pendapatanBulanIni ?? 0, 0, ',', '.') }}</p>
                    </div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 col-12">
                <div class="card card-admin-stats h-100">
                    <div class="card-body">
                        <h5>Pesan Belum Dibaca</h5>
                        <p class="fs-3 fw-bold mb-0">{{ $unreadMessagesCount ?? 0 }}</p>
                    </div>
                </div>
            </div>
        </div>

        {{-- Ringkasan Analitik Pendapatan 6 Bulan --}}
        <div class="card p-4 shadow-sm w-100 mb-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="mb-0 fw-bold">Pendapatan 6 Bulan Terakhir</h5>
                <span class="text-muted small">Total Keseluruhan: <strong>Rp {{ number_format($totalPendapatan ?? 0, 0, ',', '.') }}</strong></span>
            </div>
            <canvas id="revenueChart" height="90"></canvas>
        </div>

        {{-- Bagian Pelanggan Sedang Menginap --}}
        <div class="card p-4 shadow-sm w-100">
            <div class="card-header bg-primary text-white text-center fs-5 fw-bold">
                Pelanggan Sedang Menginap
            </div>
            <div class="card-body">
                {{-- Table Responsive Wrapper selalu dirender --}}
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead>
                            <tr>
                                <th>Pelanggan</th>
                                <th>Kamar</th>
                                <th>Tipe Kamar</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Fasilitas Tambahan</th>
                                <th>Total Harga</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pelangganCheckin as $pemesanan)
                                <tr>
                                    <td>{{ $pemesanan->user->name }}</td>
                                    <td>{{ $pemesanan->kamar->nomor_kamar }}</td>
                                    <td>{{ $pemesanan->kamar->tipeKamar->nama_tipe_kamar }}</td>
                                    <td>{{ \Carbon\Carbon::parse($pemesanan->check_in_date)->format('d M Y') }}</td>
                                    <td>{{ \Carbon\Carbon::parse($pemesanan->check_out_date)->format('d M Y') }}</td>
                                    <td>
                                        @if ($pemesanan->fasilitas->isNotEmpty())
                                            <ul class="mb-0 ps-3">
                                                @foreach ($pemesanan->fasilitas as $fasilitas)
                                                    <li>{{ $fasilitas->nama_fasilitas }} (Rp
                                                        {{ number_format($fasilitas->biaya_tambahan, 2, ',', '.') }})</li>
                                                @endforeach
                                            </ul>
                                        @else
                                            <span class="text-muted">Tidak Ada</span>
                                        @endif
                                    </td>
                                    <td>Rp {{ number_format($pemesanan->total_harga, 2, ',', '.') }}</td>
                                    <td>
                                        <div class="d-flex gap-1 flex-wrap">
                                            {{-- Tombol Tambah Fasilitas --}}
                                            <a href="{{ route('admin.pemesanans.edit', $pemesanan->id_pemesanan) }}"
                                                class="btn btn-sm btn-info text-white" title="Edit / Tambah Fasilitas">
                                                <i class="fas fa-plus"></i> Fasilitas
                                            </a>
                                            {{-- Tombol Checkout --}}
                                            <form
                                                action="{{ route('admin.pemesanans.checkout', $pemesanan->id_pemesanan) }}"
                                                method="POST"
                                                onsubmit="return confirm('Apakah Anda yakin ingin melakukan checkout untuk pelanggan ini?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-sm btn-success"
                                                    title="Checkout Pelanggan">
                                                    <i class="fas fa-check"></i> Checkout
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <div class="alert alert-info mb-0">
                                            <i class="fas fa-info-circle me-2"></i> Tidak ada pelanggan yang sedang menginap
                                            saat ini.
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
    <script>
        (function () {
            const ctx = document.getElementById('revenueChart');
            if (!ctx || typeof Chart === 'undefined') return;
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: @json($monthlyRevenueLabels ?? []),
                    datasets: [{
                        label: 'Pendapatan (Rp)',
                        data: @json($monthlyRevenueData ?? []),
                        backgroundColor: 'rgba(13, 110, 253, 0.7)',
                        borderRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true } }
                }
            });
        })();
    </script>
@endsection
