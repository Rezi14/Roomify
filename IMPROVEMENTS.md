# Daftar Perbaikan & Pengembangan (Roomify)

Dokumen ini mencatat seluruh perbaikan bug, peningkatan keamanan, arsitektur pembayaran, fitur pengguna, fitur panel admin, refactoring kode, dan pengujian otomatis yang telah diterapkan pada **Roomify** (Tahap 1 & Tahap 2).

---

## Tahap 1 — Bug, Keamanan, Arsitektur Pembayaran & Refactoring

### 1. Perbaikan Bug & Keamanan
| No | Area | Masalah Sebelumnya | Perbaikan yang Diterapkan | File Terkait |
|---|---|---|---|---|
| 1 | **Reset Password Route** | Route `password.reset` & `password.update` berada di dalam `middleware('auth')`. | Dipindahkan ke grup `middleware('guest')` bersama `forgot-password`. | `routes/web.php` |
| 2 | **Otorisasi Pembayaran (IDOR)** | `checkPaymentStatus`, `cancelBooking`, dan `simulatePaymentSuccess` tidak memverifikasi kepemilikan pesanan secara konsisten. | Ditambahkan pengecekan `$pemesanan->user_id !== Auth::id()` (`403 Forbidden`). | `app/Http/Controllers/User/BookingController.php` |
| 3 | **Keamanan Simulasi QR** | Simulasi menggunakan HTTP `GET` tanpa CSRF dan aktif di semua environment. | Diubah ke `POST` dengan `@csrf` dan dibatasi hanya saat `PAYMENT_DRIVER=simulation`. | `routes/web.php`, `BookingController.php`, `resources/views/user/payment.blade.php` |
| 4 | **Bug Overlap Status `paid`** | Checkout mengubah status menjadi `paid`, tetapi query ketersediaan kamar tidak mengecualikan `paid`. | Menggunakan `BookingStatus::blockingStatuses()` (`pending`, `confirmed`, `checked_in`) sebagai satu sumber kebenaran. | `app/Enums/BookingStatus.php`, `app/Services/BookingService.php`, `DashboardController.php` |
| 5 | **Validasi Kapasitas Tamu** | `jumlah_tamu` tidak dicek terhadap kapasitas tipe kamar di sisi server. | Validasi server-side terhadap `kamar->tipeKamar->kapasitas` dan status kamar aktif di `FormRequest`. | `StoreBookingRequest.php`, `StorePemesananRequest.php`, `UpdatePemesananRequest.php` |
| 6 | **Auto-Cancel Pesanan Expired** | Scheduler lama langsung mengubah `kamar.status_kamar = 1` dan tidak menyinkronkan status pembayaran. | Command `bookings:cancel-expired` via `BookingService` membatalkan pesanan expired & menandai `payments` sebagai `expired` tanpa menyentuh `status_kamar`. | `routes/console.php`, `app/Services/BookingService.php` |
| 7 | **Password Hardcoded & Role Lookup** | Admin membuat pelanggan baru dengan `'password123'` dan mencari role `'customer'`. | Password acak `Str::random(24)` + kirim link reset password + pencarian role `['pelanggan', 'customer']`. | `app/Http/Controllers/Admin/PemesananController.php` |
| 8 | **N+1 Query & Pagination Admin** | Daftar pemesanan dimuat sekaligus tanpa eager loading & pagination. | Eager loading `['user', 'kamar.tipeKamar', 'fasilitas', 'latestPayment', 'voucher']` + `paginate(15)`. | `Admin/PemesananController.php` |

### 2. Arsitektur Pembayaran Siap-Midtrans & Refactoring
- Tabel `payments` (`2026_12_11_000001_create_payments_table.php`), model `Payment`, konfigurasi `config/payment.php`, `PaymentService`, dan `PaymentWebhookController` (`POST /webhooks/midtrans` dengan verifikasi SHA-512).
- PHP Backed Enums: `App\Enums\BookingStatus` dan `App\Enums\PaymentStatus`.
- Service Layer (`BookingService`, `PaymentService`, `ActivityLogger`) & `FormRequest` classes.

---

## Tahap 2 — Fitur Pengguna & Panel Admin Operasional

### 3. Fitur User-Facing (Poin 2)
- **Realisasi Kontak & Inbox Admin**: `ContactController::send()` menyimpan pesan ke tabel `contact_messages`; admin dapat membaca, memfilter, membalas, dan menghapus pesan di `/admin/messages`.
- **E-Ticket / Invoice & Notifikasi Email**: Halaman invoice siap cetak/PDF di `/pesanan/{id}/invoice` (`resources/views/user/pages/invoice.blade.php`) dan notifikasi email `BookingConfirmedNotification` saat pembayaran berhasil dikonfirmasi.
- **Sistem Rating & Ulasan Kamar**: Tabel `reviews` dan endpoint `POST /pesanan/{id}/review` khusus untuk pemesanan selesai (`paid`/`checked_out`), mencegah ulasan ganda, serta agregasi `reviews_avg_rating` & `reviews_count` pada katalog kamar.
- **Kode Promo / Voucher & Kuantitas Fasilitas Fleksibel**: Tabel `vouchers` + kolom `voucher_id` & `diskon` di `pemesanans`, validasi masa berlaku/kuota/minimal transaksi, input kode voucher pada form booking, dukungan `fasilitas_qty` di `BookingService`, serta CRUD Voucher di `/admin/vouchers`.
- **Galeri Multi-Foto Tipe Kamar**: Tabel `tipe_kamar_fotos` + dukungan upload multi-foto (`fotos[]`) & hapus foto galeri di `Admin\TipeKamarController`.

### 4. Panel Admin & Operasional (Poin 3)
- **Analitik Dashboard & Export Laporan CSV**: Statistik okupansi hari ini, pendapatan bulan ini & keseluruhan, grafik pendapatan 6 bulan terakhir (Chart.js), penghitung pesan belum dibaca, dan export CSV (`/admin/laporan/export`).
- **Kalender Okupansi (Timeline 14 Hari)**: `CalendarController` (`/admin/kalender`) menampilkan status keterisian per kamar harian dengan navigasi 14 hari.
- **Pencarian & Filter Pemesanan**: Filter berdasarkan kata kunci (ID, nama/email tamu, nomor kamar) dan status pemesanan pada daftar pemesanan & riwayat admin.
- **Multi-Role RBAC & Audit Log**: Role tambahan `resepsionis` dan `housekeeping` di `RoleSeeder`, dukungan multi-role di `RoleMiddleware` (`admin,resepsionis` untuk operasional; `admin` khusus master data, voucher, export, & audit log), serta tabel `activity_logs` + viewer `/admin/audit-logs`.

---

## Automated Testing (Pest)
Seluruh 15 test (77 assertions) lulus di:
- `tests/Feature/BookingFlowTest.php` (9 tests — alur booking, validasi kapasitas, anti-double-booking, otorisasi pembayaran, simulasi, webhook Midtrans, scheduler expired, keamanan admin).
- `tests/Feature/Phase2FeaturesTest.php` (6 tests — inbox kontak & audit log, voucher & kuantitas fasilitas fleksibel, otorisasi invoice, review & anti-duplikat, multi-role RBAC & export CSV, CRUD voucher).
