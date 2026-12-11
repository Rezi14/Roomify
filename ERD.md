# Entity Relationship Diagram (ERD) — Roomify

Dokumen ini menggambarkan struktur basis data relasional lengkap pada project **Roomify** (Tahap 1 & Tahap 2) beserta seluruh relasi antar tabel.

---

## Diagram ERD (Mermaid)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "memiliki"
    USERS ||--o{ PEMESANANS : "membuat"
    USERS ||--o{ CONTACT_MESSAGES : "mengirim"
    USERS ||--o{ REVIEWS : "menulis"
    USERS ||--o{ ACTIVITY_LOGS : "melakukan"
    TIPE_KAMARS ||--o{ KAMARS : "mengkategorikan"
    TIPE_KAMARS ||--o{ TIPE_KAMAR_FOTOS : "memiliki galeri"
    TIPE_KAMARS ||--o{ REVIEWS : "menerima ulasan"
    TIPE_KAMARS ||--o{ TIPE_KAMAR_FASILITAS : "memiliki fasilitas dasar"
    FASILITAS ||--o{ TIPE_KAMAR_FASILITAS : "terpasang pada"
    KAMARS ||--o{ PEMESANANS : "dipesan pada"
    VOUCHERS ||--o{ PEMESANANS : "diterapkan pada"
    PEMESANANS ||--o{ PEMESANAN_FASILITAS : "memilih fasilitas tambahan"
    FASILITAS ||--o{ PEMESANAN_FASILITAS : "dipilih pada"
    PEMESANANS ||--o{ PAYMENTS : "memiliki transaksi"
    PEMESANANS ||--o| REVIEWS : "diulas pada"

    ROLES {
        bigint id_role PK
        string nama_role UK
        text deskripsi
        timestamp created_at
        timestamp updated_at
    }

    USERS {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at
        string password
        string remember_token
        bigint id_role FK
        timestamp created_at
        timestamp updated_at
    }

    TIPE_KAMARS {
        bigint id_tipe_kamar PK
        string nama_tipe_kamar UK
        decimal harga_per_malam
        int kapasitas
        text deskripsi
        string foto_url
        timestamp created_at
        timestamp updated_at
    }

    TIPE_KAMAR_FOTOS {
        bigint id_foto PK
        bigint id_tipe_kamar FK
        string foto_url
        string caption
        int urutan
        timestamp created_at
        timestamp updated_at
    }

    KAMARS {
        bigint id_kamar PK
        string nomor_kamar UK
        bigint id_tipe_kamar FK
        boolean status_kamar
        timestamp created_at
        timestamp updated_at
    }

    FASILITAS {
        bigint id_fasilitas PK
        string nama_fasilitas
        text deskripsi
        string icon
        decimal biaya_tambahan
        timestamp created_at
        timestamp updated_at
    }

    TIPE_KAMAR_FASILITAS {
        bigint id PK
        bigint id_tipe_kamar FK
        bigint id_fasilitas FK
        timestamp created_at
        timestamp updated_at
    }

    VOUCHERS {
        bigint id_voucher PK
        string kode UK
        string nama_voucher
        string tipe_diskon
        decimal nilai_diskon
        decimal min_transaksi
        decimal max_diskon
        int kuota
        int terpakai
        date berlaku_mulai
        date berlaku_sampai
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }

    PEMESANANS {
        bigint id_pemesanan PK
        bigint user_id FK
        bigint kamar_id FK
        bigint voucher_id FK
        date check_in_date
        date check_out_date
        int jumlah_tamu
        decimal total_harga
        decimal diskon
        string status_pemesanan
        timestamp created_at
        timestamp updated_at
    }

    PEMESANAN_FASILITAS {
        bigint id PK
        bigint id_pemesanan FK
        bigint id_fasilitas FK
        int jumlah
        decimal total_harga_fasilitas
        timestamp created_at
        timestamp updated_at
    }

    PAYMENTS {
        bigint id_payment PK
        bigint id_pemesanan FK
        string order_code UK
        string provider
        string payment_method
        decimal amount
        string status
        string snap_token
        string payment_url
        string external_transaction_id
        json payload
        timestamp expired_at
        timestamp paid_at
        timestamp created_at
        timestamp updated_at
    }

    REVIEWS {
        bigint id_review PK
        bigint user_id FK
        bigint id_pemesanan FK_UK
        bigint id_tipe_kamar FK
        tinyint rating
        text komentar
        timestamp created_at
        timestamp updated_at
    }

    CONTACT_MESSAGES {
        bigint id_message PK
        bigint user_id FK
        string name
        string email
        string subject
        text message
        string status
        text admin_reply
        timestamp replied_at
        timestamp created_at
        timestamp updated_at
    }

    ACTIVITY_LOGS {
        bigint id PK
        bigint user_id FK
        string action
        string subject_type
        bigint subject_id
        text description
        json properties
        string ip_address
        timestamp created_at
        timestamp updated_at
    }
```

---

## Penjelasan Relasi Antar Tabel

1. **`roles` 1 — N `users`**: Role (`admin`, `pelanggan`, `resepsionis`, `housekeeping`) terhubung ke pengguna melalui `users.id_role` (`ON DELETE SET NULL`).
2. **`tipe_kamars` 1 — N `kamars`**: Kategori kamar ke unit fisik kamar melalui `kamars.id_tipe_kamar` (`ON DELETE RESTRICT`).
3. **`tipe_kamars` 1 — N `tipe_kamar_fotos`**: Galeri multi-foto per tipe kamar (`ON DELETE CASCADE`).
4. **`tipe_kamars` M — N `fasilitas` (`tipe_kamar_fasilitas`)**: Fasilitas dasar gratis yang melekat pada tipe kamar.
5. **`users` 1 — N `pemesanans` & `kamars` 1 — N `pemesanans`**: Transaksi pemesanan kamar oleh pelanggan dengan status `pending`, `confirmed`, `checked_in`, `checked_out`, `paid`, atau `cancelled`.
6. **`vouchers` 1 — N `pemesanans`**: Kode promo opsional (`voucher_id`, `ON DELETE SET NULL`) beserta nominal potongan di `pemesanans.diskon`.
7. **`pemesanans` M — N `fasilitas` (`pemesanan_fasilitas`)**: Fasilitas tambahan berbayar dengan kuantitas (`jumlah`) dan snapshot total harga (`total_harga_fasilitas`).
8. **`pemesanans` 1 — N `payments`**: Catatan transaksi pembayaran (mendukung mode `simulation` maupun `midtrans`).
9. **`pemesanans` 1 — 0..1 `reviews`**: Satu ulasan & rating (1–5) per pemesanan selesai, terhubung juga ke `users` dan `tipe_kamars`.
10. **`users` 0..1 — N `contact_messages`**: Pesan kontak dari pengunjung atau user login, dilengkapi status (`unread`/`read`/`replied`) dan balasan admin.
11. **`users` 0..1 — N `activity_logs`**: Audit log operasional (konfirmasi, check-in/out, voucher, balasan kontak, pembayaran).

---

## Tabel Infrastruktur Laravel
- `sessions`, `password_reset_tokens`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`.
