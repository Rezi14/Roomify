@extends('layouts.admin.app')

@section('title', 'Kalender Okupansi - Roomify Admin')

@section('content')
    <div class="container-fluid px-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
            <h2 class="mb-0">Kalender Okupansi (14 Hari)</h2>
            <div class="d-flex gap-2">
                <a href="{{ route('admin.calendar.index', ['start_date' => $startDate->copy()->subDays(14)->toDateString()]) }}"
                    class="btn btn-outline-secondary btn-sm">&larr; 14 Hari Sebelumnya</a>
                <a href="{{ route('admin.calendar.index') }}" class="btn btn-outline-primary btn-sm">Hari Ini</a>
                <a href="{{ route('admin.calendar.index', ['start_date' => $startDate->copy()->addDays(14)->toDateString()]) }}"
                    class="btn btn-outline-secondary btn-sm">14 Hari Berikutnya &rarr;</a>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body">
                <div class="mb-3 d-flex gap-3 small">
                    <span><span class="badge bg-warning text-dark">Pending</span> Menunggu Bayar</span>
                    <span><span class="badge bg-success">Confirmed</span> Terkonfirmasi</span>
                    <span><span class="badge bg-primary">Checked In</span> Sedang Menginap</span>
                    <span><span class="badge bg-light text-muted border">Kosong</span> Tersedia</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle text-center">
                        <thead class="table-light">
                            <tr>
                                <th class="text-start" style="min-width: 150px;">Kamar</th>
                                @foreach ($dates as $date)
                                    <th style="min-width: 72px;">
                                        <div>{{ $date->format('d M') }}</div>
                                        <small class="text-muted">{{ $date->format('D') }}</small>
                                    </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($kamars as $kamar)
                                <tr>
                                    <td class="text-start">
                                        <strong>No. {{ $kamar->nomor_kamar }}</strong>
                                        <div class="small text-muted">{{ $kamar->tipeKamar->nama_tipe_kamar ?? '-' }}</div>
                                    </td>
                                    @foreach ($dates as $date)
                                        @php
                                            $booking = $kamar->pemesanans->first(function ($p) use ($date) {
                                                return $p->check_in_date->lte($date) && $p->check_out_date->gt($date);
                                            });
                                            $cellClass = match ($booking?->status_pemesanan) {
                                                'pending' => 'bg-warning text-dark',
                                                'confirmed' => 'bg-success text-white',
                                                'checked_in' => 'bg-primary text-white',
                                                default => '',
                                            };
                                        @endphp
                                        <td class="{{ $cellClass }}">
                                            @if ($booking)
                                                <a href="{{ route('admin.pemesanans.show', $booking->id_pemesanan) }}"
                                                    class="text-decoration-none {{ $booking->status_pemesanan === 'pending' ? 'text-dark' : 'text-white' }} small fw-semibold"
                                                    title="{{ $booking->user->name ?? 'Tamu' }} (#{{ $booking->id_pemesanan }})">
                                                    #{{ $booking->id_pemesanan }}
                                                </a>
                                            @else
                                                <span class="text-muted small">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
