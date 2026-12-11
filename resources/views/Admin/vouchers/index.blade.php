@extends('layouts.admin.app')

@section('title', 'Manajemen Voucher - Roomify Admin')

@section('content')
    <div class="container-fluid px-4">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0">Manajemen Voucher Promo</h2>
            <a href="{{ route('admin.vouchers.create') }}" class="btn btn-primary">Tambah Voucher</a>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama</th>
                                <th>Diskon</th>
                                <th>Min. Transaksi</th>
                                <th>Kuota</th>
                                <th>Masa Berlaku</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($vouchers as $voucher)
                                <tr>
                                    <td><code>{{ $voucher->kode }}</code></td>
                                    <td>{{ $voucher->nama_voucher }}</td>
                                    <td>
                                        @if ($voucher->tipe_diskon === 'percentage')
                                            {{ rtrim(rtrim((string) $voucher->nilai_diskon, '0'), '.') }}%
                                        @else
                                            Rp {{ number_format((float) $voucher->nilai_diskon, 0, ',', '.') }}
                                        @endif
                                    </td>
                                    <td>Rp {{ number_format((float) $voucher->min_transaksi, 0, ',', '.') }}</td>
                                    <td>{{ $voucher->terpakai }} / {{ $voucher->kuota ?? '∞' }}</td>
                                    <td>
                                        {{ $voucher->berlaku_mulai?->format('d M Y') ?? '-' }} s/d
                                        {{ $voucher->berlaku_sampai?->format('d M Y') ?? '-' }}
                                    </td>
                                    <td>
                                        <span class="badge {{ $voucher->is_active ? 'bg-success' : 'bg-secondary' }}">
                                            {{ $voucher->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="d-flex gap-1">
                                        <a href="{{ route('admin.vouchers.edit', $voucher->id_voucher) }}" class="btn btn-sm btn-warning">Edit</a>
                                        <form action="{{ route('admin.vouchers.destroy', $voucher->id_voucher) }}" method="POST"
                                            onsubmit="return confirm('Hapus voucher ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-muted">Belum ada voucher promo.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-3 d-flex justify-content-end">
                    {{ $vouchers->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
    </div>
@endsection
