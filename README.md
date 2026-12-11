# Roomify — Sistem Manajemen & Pemesanan Kamar Hotel

**Roomify** adalah aplikasi web pemesanan dan manajemen kamar hotel berbasis **Laravel 12** yang menyediakan antarmuka lengkap untuk **Pelanggan** (pencarian kamar, filter ketersediaan tanggal, pemesanan dengan fasilitas tambahan & kode voucher, e-ticket/invoice, ulasan kamar, dan pembayaran) serta **Admin & Resepsionis** (analitik pendapatan, kalender okupansi, manajemen kamar/galeri, voucher promo, inbox kontak, check-in/check-out, export laporan CSV, dan audit log).

---

## Fitur Utama

### Pelanggan (User)
- **Pencarian & Filter Kamar**: Filter berdasarkan tanggal check-in/check-out (cek ketersediaan anti-overlap), tipe kamar, rentang harga, fasilitas dasar, serta informasi galeri foto & rating ulasan.
- **Pemesanan Kamar & Kode Promo**: Kalkulasi otomatis durasi menginap, biaya kamar, kuantitas fasilitas tambahan fleksibel, dan validasi kode voucher promo (`percentage` maupun `fixed`) dengan validasi kapasitas tamu di sisi server.
- **Pembayaran & Batas Waktu Otomatis**: Halaman pembayaran QRIS dengan countdown timer (default 10 menit), polling status otomatis, pembatalan mandiri, dan arsitektur pembayaran siap integrasi **Midtrans** (tabel `payments` + endpoint webhook SHA-512).
- **E-Ticket / Invoice & Notifikasi Email**: Halaman invoice siap cetak/PDF (`/pesanan/{id}/invoice`) dan notifikasi email otomatis saat pembayaran dikonfirmasi.
- **Rating & Ulasan Kamar**: Tamu yang telah menyelesaikan menginap (`paid`/`checked_out`) dapat memberikan rating (1–5) dan komentar satu kali per pesanan.
- **Form Kontak**: Pesan kontak tersimpan ke database (`contact_messages`) dan dapat ditindaklanjuti admin melalui Inbox.

### Panel Admin & Resepsionis
- **Dashboard Analitik & Export CSV**: Ringkasan total kamar, tingkat okupansi hari ini, pendapatan bulan ini, grafik pendapatan 6 bulan terakhir (Chart.js), jumlah pesan belum dibaca, dan export laporan transaksi ke CSV (`/admin/laporan/export`).
- **Kalender Okupansi (Timeline 14 Hari)**: Tampilan jadwal keterisian per nomor kamar dengan navigasi periode (`/admin/kalender`).
- **Manajemen Pemesanan & Riwayat**: Pencarian, filter status, pagination, tambah pemesanan (pelanggan lama/baru), konfirmasi, check-in, dan check-out.
- **CRUD Master Data**: `Tipe Kamar` (termasuk galeri multi-foto), `Kamar`, `Fasilitas`, `Voucher Promo`, `Inbox Kontak`, dan `Pengguna`.
- **Multi-Role RBAC & Audit Log**: Role `admin`, `resepsionis`, `housekeeping`, dan `pelanggan` disertai pencatatan aktivitas operasional (`/admin/audit-logs`).

---

## Tech Stack
- **Backend**: PHP `^8.2`, Laravel `^12.0`
- **Frontend**: Blade Templates, Bootstrap 5, Chart.js, Vite
- **Database**: SQLite / MySQL / PostgreSQL (default lokal SQLite / Herd)
- **Testing**: Pest PHP `^4.1`

---

## Instalasi & Menjalankan Secara Lokal

1. **Clone & masuk ke direktori project**
   ```bash
   git clone <repository-url>
   cd Roomify
   ```

2. **Install dependensi PHP & Frontend**
   ```bash
   composer install
   npm install
   ```

3. **Salin file environment & generate application key**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi database & jalankan migrasi + seeder**
   ```bash
   php artisan migrate:fresh --seed
   ```

5. **Jalankan server pengembangan**
   ```bash
   composer dev
   # atau jalankan terpisah:
   php artisan serve
   npm run dev
   ```

### Akun Admin Default (Hasil Seeder)
- **Email**: `hoshi1014@gmail.com`
- **Password**: `123`

> **Catatan**: Segera ganti kredensial default sebelum digunakan di lingkungan staging/production.

---

## Konfigurasi Pembayaran (Simulasi & Midtrans)

Atur variabel berikut di `.env`:
```env
PAYMENT_DRIVER=simulation      # simulation | midtrans
PAYMENT_EXPIRY_MINUTES=10
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
```

- Pada mode `simulation`, tombol simulasi pembayaran QRIS tersedia di halaman pembayaran khusus untuk pemilik pesanan (dilindungi CSRF & otorisasi).
- Pada mode `midtrans`, tombol simulasi otomatis dinonaktifkan (`403`) dan status pembayaran diterima melalui endpoint webhook `POST /webhooks/midtrans` dengan verifikasi signature SHA-512.

---

## Scheduler & Otomasi

Roomify menyediakan Artisan command untuk membatalkan pesanan `pending` yang melewati batas waktu pembayaran secara otomatis:
```bash
php artisan bookings:cancel-expired
```
Untuk menjalankan scheduler secara berkala di lokal:
```bash
php artisan schedule:work
```

---

## Menjalankan Pengujian (Pest)

```bash
php artisan test tests/Feature/BookingFlowTest.php tests/Feature/Phase2FeaturesTest.php
```

---

## Dokumentasi Tambahan
- [IMPROVEMENTS.md](IMPROVEMENTS.md) — Daftar lengkap perbaikan Tahap 1 & Tahap 2.
- [COMPARISON.md](COMPARISON.md) — Perbandingan kondisi project sebelum vs sesudah improvement.
- [ERD.md](ERD.md) — Entity Relationship Diagram (Mermaid) dan spesifikasi lengkap seluruh tabel database Roomify.
