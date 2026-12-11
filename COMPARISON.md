# Perbandingan Project Roomify — Sebelum vs Sesudah Improvement

Dokumen ini merangkum perbandingan menyeluruh kondisi project **Roomify** sebelum dan sesudah penerapan perbaikan Tahap 1 (Bug, Keamanan, Pembayaran, Refactoring, Testing) dan Tahap 2 (Fitur User & Panel Admin Operasional).

---

## 1. Ringkasan Metrik Kuantitatif

| Aspek | Sebelum Improvement | Sesudah Improvement |
|---|---|---|
| **Tabel Domain Database** | 7 tabel (`roles`, `users`, `tipe_kamars`, `kamars`, `pemesanans`, `fasilitas`, + 2 pivot) | **13 tabel** (+ `payments`, `contact_messages`, `vouchers`, `reviews`, `tipe_kamar_fotos`, `activity_logs`) |
| **Role Pengguna** | 2 role (`admin`, `pelanggan`) | **4 role** (`admin`, `pelanggan`, `resepsionis`, `housekeeping`) dengan multi-role RBAC |
| **Arsitektur Layer** | Logika bisnis & validasi menumpuk di Controller (terduplikasi di 3 controller) | Terpisah ke **Enums** (`BookingStatus`, `PaymentStatus`), **Services** (`BookingService`, `PaymentService`, `ActivityLogger`), dan **FormRequests** |
| **Automated Test (Pest)** | 13 test bawaan starter kit gagal, 0 test untuk alur booking/admin | **36/36 test lulus (0 failed, 124 assertions)** mencakup auth, booking, payment, webhook, voucher, review, RBAC, dan audit log |
| **Dokumentasi Project** | `README.md` default bawaan Laravel | `README.md` lengkap + `IMPROVEMENTS.md` + `ERD.md` + `COMPARISON.md` |

---

## 2. Perbandingan Keamanan & Perbaikan Bug

| Area | Sebelum Improvement | Sesudah Improvement |
|---|---|---|
| **Reset Password** | Route `password.reset` & `password.update` berada di `middleware('auth')` sehingga user yang lupa password tidak bisa mengaksesnya. | Dipindahkan ke `middleware('guest')` sehingga alur lupa & reset password berjalan semestinya. |
| **Otorisasi Pembayaran (IDOR)** | `checkPaymentStatus`, `cancelBooking`, dan `simulatePaymentSuccess` tidak konsisten mengecek kepemilikan pesanan. | Seluruh endpoint pembayaran memverifikasi `$pemesanan->user_id === Auth::id()` dan mengembalikan `403 Forbidden` jika bukan pemilik. |
| **Simulasi Pembayaran QR** | Menggunakan HTTP `GET` tanpa proteksi CSRF dan aktif di semua environment. | Menggunakan HTTP `POST` + `@csrf`, hanya aktif & tampil saat `PAYMENT_DRIVER=simulation`, otomatis `403` pada driver lain. |
| **Cek Ketersediaan Kamar (`paid`)** | Status `paid` setelah checkout tidak dikecualikan pada query overlap, sehingga pesanan selesai berpotensi memblokir tanggal kamar. | Menggunakan `BookingStatus::blockingStatuses()` (`pending`, `confirmed`, `checked_in`) sebagai satu sumber kebenaran di semua controller. |
| **Validasi Kapasitas Tamu** | Hanya `min:1` di server; jumlah tamu melebihi kapasitas kamar tidak ditolak backend. | Validasi server-side di `FormRequest` menolak `jumlah_tamu > kapasitas` dan menolak kamar berstatus maintenance (`status_kamar = false`). |
| **Auto-Cancel Pesanan Expired** | Closure anonim di `routes/console.php` mengubah `kamar.status_kamar = 1` (berisiko mengaktifkan kamar maintenance) dan tidak menyinkronkan status pembayaran. | Command bernama `bookings:cancel-expired` via `BookingService` membatalkan pesanan expired & menandai payment `expired` tanpa menyentuh `status_kamar`. |
| **User Baru oleh Admin** | Password hardcoded `'password123'` dan pencarian role `'customer'` (tidak cocok dengan `'pelanggan'` di seeder). | Password acak `Str::random(24)`, kirim link reset password otomatis, dan pencarian role `['pelanggan', 'customer']`. |
| **Performa Query Admin** | Daftar pemesanan admin memuat semua data tanpa eager loading (N+1 query) dan tanpa pagination. | Eager loading lengkap (`user`, `kamar.tipeKamar`, `fasilitas`, `latestPayment`, `voucher`) + `paginate(15)` + filter & pencarian. |

---

## 3. Perbandingan Sistem Pembayaran

| Aspek | Sebelum Improvement | Sesudah Improvement |
|---|---|---|
| **Penyimpanan Transaksi** | Tidak ada tabel `payments`; status bayar hanya menempel di `pemesanans.status_pemesanan`. | Tabel `payments` terpisah dengan `order_code` unik (`RMF-...`), `provider`, `payment_method`, `amount`, `status`, `snap_token`, `external_transaction_id`, `payload`, `expired_at`, dan `paid_at`. |
| **Integrasi Gateway** | Hanya simulasi statis tanpa konfigurasi driver. | Arsitektur siap-Midtrans (`config/payment.php`, `.env.example`, `PaymentService`) dengan driver `simulation` untuk lokal/dev dan `midtrans` untuk Sandbox/Production. |
| **Webhook Verifikasi** | Tidak tersedia. | Endpoint `POST /webhooks/midtrans` (`PaymentWebhookController`) dengan verifikasi signature SHA-512 dan pemetaan status `settlement`/`capture`/`expire`/`cancel`/`deny`. |
| **Notifikasi Konfirmasi** | Tidak ada notifikasi email setelah bayar. | Mengirim `BookingConfirmedNotification` berisi detail menginap & tautan E-Ticket/Invoice. |

---

## 4. Perbandingan Fitur Pelanggan (User-Facing)

| Fitur | Sebelum Improvement | Sesudah Improvement |
|---|---|---|
| **Form Kontak** | Hanya validasi lalu redirect sukses tanpa menyimpan pesan ke database atau mengirim email. | Tersimpan permanen ke tabel `contact_messages` dan masuk ke Inbox Admin untuk dibalas. |
| **Bukti / Invoice** | Hanya tombol `window.print()` pada halaman detail pesanan. | Halaman khusus **E-Ticket / Invoice** siap cetak/PDF (`/pesanan/{id}/invoice`) dengan kode pembayaran, rincian kamar, fasilitas, diskon voucher, dan otorisasi akses. |
| **Rating & Ulasan Kamar** | Tidak tersedia. | Pelanggan yang selesai menginap (`paid`/`checked_out`) dapat memberi rating 1–5 & komentar (1x per pesanan); rata-rata rating (`★`) tampil di kartu katalog kamar. |
| **Kode Promo / Voucher** | Tidak tersedia. | Input kode voucher pada form booking dengan validasi aktif/tanggal/kuota/minimal transaksi dan kalkulasi diskon `percentage` (beserta `max_diskon`) maupun `fixed`. |
| **Fasilitas Tambahan** | Kuantitas pivot hardcoded `1` di backend dan tanpa input jumlah di UI. | Mendukung input `fasilitas_qty` (1–20) di UI, kalkulasi real-time `biaya × qty` di `booking.js`, dan tersimpan akurat di pivot `pemesanan_fasilitas`. |
| **Galeri Foto Kamar** | Hanya 1 kolom `foto_url` per tipe kamar. | Mendukung multi-foto melalui tabel `tipe_kamar_fotos` beserta upload & hapus galeri di panel admin. |

---

## 5. Perbandingan Panel Admin & Operasional

| Fitur | Sebelum Improvement | Sesudah Improvement |
|---|---|---|
| **Dashboard Admin** | Hanya 3 angka statistik dasar (`totalKamar`, `totalPemesanan`, `totalPengguna`) dan tabel tamu check-in. | Dilengkapi **Okupansi Hari Ini (%)**, **Pendapatan Bulan Ini & Keseluruhan**, **Grafik Pendapatan 6 Bulan (Chart.js)**, **Pesan Belum Dibaca**, dan tombol **Export Laporan CSV**. |
| **Laporan Keuangan** | Tidak ada fitur export. | Export laporan transaksi ke **CSV** (`/admin/laporan/export`) dengan filter `start_date` & `end_date` (UTF-8 BOM siap buka di Excel). |
| **Kalender Okupansi** | Tidak tersedia. | **Kalender Timeline 14 Hari** (`/admin/kalender`) per nomor kamar dengan status warna (`pending`, `confirmed`, `checked_in`, kosong) dan navigasi periode. |
| **Pencarian & Filter** | Daftar pemesanan & riwayat tidak punya filter/pencarian dan tanpa pagination. | Tersedia pencarian (ID, nama/email tamu, nomor kamar), filter status, dan pagination Bootstrap 5. |
| **Manajemen Promo & Inbox** | Tidak tersedia. | CRUD **Voucher Promo** (`/admin/vouchers`) dan **Inbox Kontak** (`/admin/messages`) lengkap dengan filter status & fitur balas pesan. |
| **RBAC & Audit Log** | Hanya 1 grup `admin`, tanpa pencatatan riwayat aksi staff. | Pemisahan akses **Operasional (`admin,resepsionis`)** vs **Admin-Only (`admin`)**, ditambah **Audit Log** (`/admin/audit-logs`) yang mencatat pembayaran, konfirmasi, check-in/out, voucher, dan balasan kontak. |

---

## 6. Perbandingan Arsitektur Alur Booking

```mermaid
flowchart LR
    subgraph Before["Sebelum Improvement"]
        direction TB
        B1["User / Admin Controller"] --> B2["Validasi & Cek Overlap Duplikat di 3 Controller"]
        B2 --> B3["Simpan ke pemesanans (tanpa tabel payments)"]
        B3 --> B4["GET /simulasi/qr-scan (tanpa CSRF & tanpa cek owner)"]
    end

    subgraph After["Sesudah Improvement"]
        direction TB
        A1["FormRequest (Validasi + Kapasitas + Voucher)"] --> A2["BookingService (Overlap BlockingStatuses + Pricing + Qty)"]
        A2 --> A3["PaymentService (Tabel payments + Order Code)"]
        A3 --> A4["POST Simulasi (CSRF + Owner + Driver Guard) / Webhook Midtrans SHA-512"]
        A4 --> A5["Invoice + Email Notification + ActivityLogger"]
    end

    Before --> After
```
