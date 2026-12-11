@extends('layouts.admin.app')

@section('title', 'Manajemen Pemesanan - Roomify Admin')

@section('content')
    <div class="container-fluid px-4">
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

        {{-- Header Halaman --}}
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Manajemen Pemesanan</h2>
            <a href="{{ route('admin.pemesanans.create') }}" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i> Tambah Pemesanan Baru
            </a>
        </div>

        {{-- Tabel Daftar Pemesanan --}}
        <div class="card p-4 shadow-sm">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.pemesanans.index') }}" class="row g-2 mb-3">
                    <div class="col-md-5">
                        <input type="text" name="search" class="form-control form-control-sm"
                            placeholder="Cari ID, nama/email pelanggan, atau nomor kamar..."
                            value="{{ $search ?? '' }}">
                    </div>
                    <div class="col-md-3">
                        <select name="status" class="form-select form-select-sm">
                            <option value="">Semua Status</option>
                            @foreach (\App\Enums\BookingStatus::cases() as $st)
                                <option value="{{ $st->value }}" @selected(($status ?? '') === $st->value)>
                                    {{ $st->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
                        <a href="{{ route('admin.pemesanans.index') }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                    </div>
                </form>
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle">
                        <thead>
                            <tr>
                                <th>Pelanggan</th>
                                <th>Kamar</th>
                                <th>Tipe Kamar</th>
                                <th>Check-in</th>
                                <th>Check-out</th>
                                <th>Status</th>
                                <th>Total Harga</th>
                                <th>Fasilitas Tambahan</th>
                                <th style="width: 120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pemesanans as $pemesanan)
                                <tr>
                                    <td>{{ $pemesanan->user->name ?? 'N/A' }}</td>
                                    <td>{{ $pemesanan->kamar->nomor_kamar ?? 'N/A' }}</td>
                                    <td>{{ $pemesanan->kamar->tipeKamar->nama_tipe_kamar ?? 'N/A' }}</td>
                                    <td>{{ \Carbon\Carbon::parse($pemesanan->check_in_date)->format('d M Y') }}</td>
                                    <td>{{ \Carbon\Carbon::parse($pemesanan->check_out_date)->format('d M Y') }}</td>
                                    <td>
                                        <span
                                            class="badge {{ $pemesanan->status_pemesanan == 'pending' ? 'bg-warning text-dark' : ($pemesanan->status_pemesanan == 'confirmed' ? 'bg-success' : ($pemesanan->status_pemesanan == 'checked_in' ? 'bg-primary' : ($pemesanan->status_pemesanan == 'checked_out' ? 'bg-info' : 'bg-secondary'))) }}">
                                            {{ ucfirst(str_replace('_', ' ', $pemesanan->status_pemesanan)) }}
                                        </span>
                                    </td>
                                    <td>Rp {{ number_format($pemesanan->total_harga, 2, ',', '.') }}</td>
                                    <td>
                                        @if ($pemesanan->fasilitas->isNotEmpty())
                                            <ul class="list-unstyled mb-0">
                                                @foreach ($pemesanan->fasilitas as $fasilitas)
                                                    <li>- {{ $fasilitas->nama_fasilitas }}</li>
                                                @endforeach
                                            </ul>
                                        @else
                                            Tidak Ada
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-grid gap-1">
                                            <a href="{{ route('admin.pemesanans.show', $pemesanan->id_pemesanan) }}"
                                                class="btn btn-sm btn-info w-100 text-white" title="Lihat Detail">
                                                <i class="fas fa-eye"></i> Detail
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center py-4">
                                        <div class="alert alert-info mb-0">
                                            <i class="fas fa-info-circle me-2"></i> Tidak ada Pesanan Masuk
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (method_exists($pemesanans, 'links'))
                    <div class="mt-3 d-flex justify-content-end">
                        {{ $pemesanans->links('pagination::bootstrap-5') }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
