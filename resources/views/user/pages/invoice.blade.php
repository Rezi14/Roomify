<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #{{ $pemesanan->id_pemesanan }} - Roomify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
            .card { box-shadow: none !important; border: 1px solid #dee2e6 !important; }
        }
    </style>
</head>
<body class="bg-light py-4">
    <div class="container" style="max-width: 820px;">
        <div class="d-flex justify-content-between align-items-center mb-3 no-print">
            <a href="{{ url()->previous() }}" class="btn btn-outline-secondary btn-sm">&larr; Kembali</a>
            <button onclick="window.print()" class="btn btn-primary btn-sm">Cetak / Simpan PDF</button>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-body p-5">
                <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4">
                    <div>
                        <h3 class="fw-bold text-primary mb-1">ROOMIFY HOTEL</h3>
                        <p class="text-muted small mb-0">E-Ticket &amp; Bukti Pembayaran Resmi</p>
                    </div>
                    <div class="text-end">
                        <h5 class="fw-bold mb-1">INVOICE #{{ $pemesanan->id_pemesanan }}</h5>
                        @if ($pemesanan->latestPayment)
                            <div class="small text-muted">Kode Bayar: <strong>{{ $pemesanan->latestPayment->order_code }}</strong></div>
                        @endif
                        <div class="small text-muted">Tanggal: {{ $pemesanan->created_at?->format('d M Y, H:i') }}</div>
                        <span class="badge bg-success mt-1 text-uppercase">{{ str_replace('_', ' ', $pemesanan->status_pemesanan) }}</span>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-6">
                        <h6 class="text-uppercase text-muted small fw-bold">Informasi Tamu</h6>
                        <p class="fw-bold mb-0">{{ $pemesanan->user->name ?? '-' }}</p>
                        <p class="text-muted small mb-0">{{ $pemesanan->user->email ?? '-' }}</p>
                        <p class="text-muted small mb-0">Jumlah Tamu: {{ $pemesanan->jumlah_tamu }} orang</p>
                    </div>
                    <div class="col-6 text-end">
                        <h6 class="text-uppercase text-muted small fw-bold">Detail Menginap</h6>
                        <p class="fw-bold mb-0">{{ $pemesanan->kamar->tipeKamar->nama_tipe_kamar ?? '-' }} (No. {{ $pemesanan->kamar->nomor_kamar ?? '-' }})</p>
                        <p class="text-muted small mb-0">Check-in: {{ $pemesanan->check_in_date?->format('d M Y') }}</p>
                        <p class="text-muted small mb-0">Check-out: {{ $pemesanan->check_out_date?->format('d M Y') }}</p>
                    </div>
                </div>

                @php
                    $durasi = max(1, (int) $pemesanan->check_in_date->diffInDays($pemesanan->check_out_date));
                    $hargaKamar = (float) ($pemesanan->kamar->tipeKamar->harga_per_malam ?? 0) * $durasi;
                @endphp

                <table class="table table-bordered align-middle mb-4">
                    <thead class="table-light">
                        <tr>
                            <th>Item</th>
                            <th class="text-center">Qty / Durasi</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>{{ $pemesanan->kamar->tipeKamar->nama_tipe_kamar ?? 'Kamar' }} (No. {{ $pemesanan->kamar->nomor_kamar ?? '-' }})</td>
                            <td class="text-center">{{ $durasi }} malam</td>
                            <td class="text-end">Rp {{ number_format($hargaKamar, 0, ',', '.') }}</td>
                        </tr>
                        @foreach ($pemesanan->fasilitas as $fasilitas)
                            <tr>
                                <td>Fasilitas Tambahan: {{ $fasilitas->nama_fasilitas }}</td>
                                <td class="text-center">{{ $fasilitas->pivot->jumlah ?? 1 }}</td>
                                <td class="text-end">Rp {{ number_format((float) ($fasilitas->pivot->total_harga_fasilitas ?? $fasilitas->biaya_tambahan), 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        @if ((float) $pemesanan->diskon > 0)
                            <tr class="table-success">
                                <td colspan="2">Diskon Voucher {{ $pemesanan->voucher ? '(' . $pemesanan->voucher->kode . ')' : '' }}</td>
                                <td class="text-end">- Rp {{ number_format((float) $pemesanan->diskon, 0, ',', '.') }}</td>
                            </tr>
                        @endif
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2" class="text-end fs-5">Total Bayar</th>
                            <th class="text-end fs-5 text-primary">Rp {{ number_format((float) $pemesanan->total_harga, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                </table>

                <p class="text-muted small text-center mb-0">
                    Harap tunjukkan e-ticket/invoice ini saat melakukan check-in di meja resepsionis Roomify Hotel.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
