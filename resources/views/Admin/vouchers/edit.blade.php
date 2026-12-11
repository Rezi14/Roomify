@extends('layouts.admin.app')

@section('title', 'Edit Voucher - Roomify Admin')

@section('content')
    <div class="container-fluid px-4">
        <h2 class="mb-4">Edit Voucher: {{ $voucher->kode }}</h2>
        <div class="card shadow-sm">
            <div class="card-body">
                <form action="{{ route('admin.vouchers.update', $voucher->id_voucher) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Kode Voucher</label>
                            <input type="text" name="kode" class="form-control" value="{{ old('kode', $voucher->kode) }}" required>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Nama Voucher</label>
                            <input type="text" name="nama_voucher" class="form-control" value="{{ old('nama_voucher', $voucher->nama_voucher) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tipe Diskon</label>
                            <select name="tipe_diskon" class="form-select" required>
                                <option value="percentage" @selected(old('tipe_diskon', $voucher->tipe_diskon) === 'percentage')>Persentase (%)</option>
                                <option value="fixed" @selected(old('tipe_diskon', $voucher->tipe_diskon) === 'fixed')>Nominal Tetap (Rp)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nilai Diskon</label>
                            <input type="number" step="0.01" name="nilai_diskon" class="form-control" value="{{ old('nilai_diskon', $voucher->nilai_diskon) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Maksimal Diskon (Opsional)</label>
                            <input type="number" step="0.01" name="max_diskon" class="form-control" value="{{ old('max_diskon', $voucher->max_diskon) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Min. Transaksi</label>
                            <input type="number" step="0.01" name="min_transaksi" class="form-control" value="{{ old('min_transaksi', $voucher->min_transaksi) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Kuota</label>
                            <input type="number" name="kuota" class="form-control" value="{{ old('kuota', $voucher->kuota) }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Berlaku Mulai</label>
                            <input type="date" name="berlaku_mulai" class="form-control" value="{{ old('berlaku_mulai', $voucher->berlaku_mulai?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Berlaku Sampai</label>
                            <input type="date" name="berlaku_sampai" class="form-control" value="{{ old('berlaku_sampai', $voucher->berlaku_sampai?->format('Y-m-d')) }}">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" @checked(old('is_active', $voucher->is_active))>
                                <label class="form-check-label" for="is_active">Aktif</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Perbarui</button>
                        <a href="{{ route('admin.vouchers.index') }}" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
