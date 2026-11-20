# Struktur Database — SIRESTEDUH

Dokumen ini mendeskripsikan struktur database aplikasi **SIRESTEDUH** (Sistem Reservasi & Manajemen Wisata BUMDes Wisata Teduh) berdasarkan skema/migrasi aktual.

- **DB engine (dev saat ini):** SQLite
- **Konvensi:** `PK` = Primary Key, `FK` = Foreign Key, `UQ` = Unique, `NN` = Not Null, `NULL` = boleh kosong
- **Timestamp:** sebagian besar tabel bisnis menggunakan `created_at`, `updated_at` (Laravel timestamps)

## Ringkasan Tabel

| Kelompok | Tabel | Fungsi |
|---|---|---|
| Pengguna & akses | `users`, `personal_access_tokens`, `password_reset_tokens`, `sessions` | Akun internal, token API, reset password, sesi |
| Master data | `visitors`, `units`, `products`, `glamping_packages`, `aula_packages`, `settings`, `images` | Data tamu, unit, produk, paket, konfigurasi, media |
| Reservasi & pembayaran | `reservations`, `reservation_addons`, `payments`, `tickets` | Pemesanan, addon, pembayaran, e-ticket check-in |
| POS | `pos_transactions`, `pos_transaction_details` | Transaksi kasir dan rinciannya |
| Operasional & pendukung | `activity_logs`, `chatbot_messages` | Audit/log aktivitas, riwayat chatbot |
| Infrastruktur framework | `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations` | Cache, antrian, riwayat migrasi |

## Ringkasan Relasi Utama

| Relasi | Kardinalitas | Keterangan |
|---|---|---|
| `visitors` → `reservations` | 1 : N | Satu tamu dapat membuat banyak reservasi (`reservations.visitor_id`) |
| `units` → `reservations` | 1 : N (opsional) | Reservasi dapat terkait unit (`reservations.unit_id`, nullable) |
| `reservations` → `reservation_addons` | 1 : N | Rincian addon reservasi (`reservation_addons.reservation_id`) |
| `products` → `reservation_addons` | 1 : N | Produk addon yang dipilih (`reservation_addons.product_id`) |
| `reservations` → `payments` | 1 : 0..1 | Satu pembayaran per reservasi (`payments.reservation_id`, unique) |
| `reservations` → `tickets` | 1 : 0..1 | Satu tiket per reservasi (`tickets.reservation_id`, unique) |
| `users` → `pos_transactions` | 1 : N | Kasir/petugas pencatat transaksi (`pos_transactions.user_id`) |
| `pos_transactions` → `pos_transaction_details` | 1 : N | Baris item transaksi (`pos_transaction_details.pos_transaction_id`) |
| `products` → `pos_transaction_details` | 1 : N (opsional) | Item produk POS (`pos_transaction_details.product_id`, nullable) |
| `units` → `pos_transaction_details` | 1 : N (opsional) | Item sewa/unit POS (`pos_transaction_details.unit_id`, nullable) |
| `users` → `activity_logs` | 1 : N (opsional) | Log dapat terkait user login (`activity_logs.user_id`, nullable) |
| `units`/`products` → `images` | 1 : N (polymorphic) | Media via `images.imageable_type`, `images.imageable_id` |

> Catatan: `glamping_packages` dan `aula_packages` adalah master paket; informasi paket yang dipilih disalin ke kolom `reservations.package_*` untuk menjaga histori pesanan.

---

## 1. Tabel Bisnis Inti

### 1.1 `users`
Akun pengguna internal.

| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID pengguna |
| name | varchar | NN | Nama |
| email | varchar | UQ, NN | Email login |
| email_verified_at | datetime | NULL | Waktu verifikasi email |
| password | varchar | NN | Hash password |
| role | varchar | NN | Peran (mis. `admin`, `kasir`, `kasir_makanan`, `checkin`) |
| remember_token | varchar | NULL | Token remember-me |
| created_at | datetime | NULL | Dibuat |
| updated_at | datetime | NULL | Diubah |

**Indeks:** `users_email_unique (email)`.

### 1.2 `visitors`
Data tamu/pemesan.

| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID tamu |
| name | varchar | NN | Nama tamu |
| whatsapp_number | varchar | NULL | Nomor WhatsApp (dinormalisasi aplikasi) |
| email | varchar | NULL | Email tamu |
| created_at | datetime | NULL | Dibuat |
| updated_at | datetime | NULL | Diubah |

### 1.3 `units`
Unit/fasilitas yang dapat dipesan atau dijual.

| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID unit |
| name | varchar | NN | Nama unit |
| type | varchar (enum) | NN | `glamping`, `aula`, `alat_wisata` |
| price | numeric(12,2) | NN | Harga dasar |
| capacity | integer (unsigned) | NN | Kapasitas |
| stock | integer (unsigned) | NN, default 1 | Stok/slot |
| description | text | NULL | Deskripsi |
| created_at | datetime | NULL | Dibuat |
| updated_at | datetime | NULL | Diubah |

### 1.4 `products`
Produk addon, POS, F&B, tiket, dsb.

| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID produk |
| name | varchar | NN | Nama produk |
| category | varchar | NN | Kategori (mis. `tiket_masuk`, makanan) |
| price | numeric | NN | Harga |
| type | varchar | NN | Jenis, mis. `addon` atau `pos` |
| stock | integer | NN | Stok |
| for_kasir_makanan | tinyint(1) | NN | Boleh dijual di kasir makanan/F&B |
| created_at | datetime | NULL | Dibuat |
| updated_at | datetime | NULL | Diubah |

### 1.5 `reservations`
Data pesanan/reservasi.

| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID reservasi |
| order_code | varchar | UQ, NN | Kode order (mis. `SIRES-XXXXXXXX`) |
| visitor_id | integer | FK, NN | → `visitors.id` (cascade delete) |
| unit_id | integer | FK, NULL | → `units.id` (restrict delete) |
| package_id | varchar | NULL | Kode/ID paket terpilih |
| package_name | varchar | NULL | Nama paket (snapshot) |
| package_duration_hours | integer | NULL | Durasi paket (jam) |
| check_in_date | date | NN | Tanggal mulai/check-in |
| check_in_time | time | NULL | Waktu mulai/check-in |
| check_out_date | date | NN | Tanggal selesai/check-out |
| check_out_time | time | NULL | Waktu selesai/check-out |
| total_price | numeric | NN | Total harga |
| status | varchar | NN | Status (mis. `pending`, `waiting_verification`, `paid`, `confirmed`, `cancelled`) |
| created_at | datetime | NULL | Dibuat |
| updated_at | datetime | NULL | Diubah |

**Indeks:** `reservations_order_code_unique`, `reservations_unit_id_check_in_date_check_out_date_index` (cek ketersediaan).

### 1.6 `reservation_addons`
Item tambahan pada reservasi.

| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID addon |
| reservation_id | integer | FK, NN | → `reservations.id` (cascade delete) |
| product_id | integer | FK, NN | → `products.id` (restrict delete) |
| quantity | integer | NN | Jumlah |
| price | numeric | NN | Harga tercatat saat pemesanan |
| created_at | datetime | NULL | Dibuat |
| updated_at | datetime | NULL | Diubah |

### 1.7 `payments`
Pembayaran reservasi (manual transfer / gateway).

| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID pembayaran |
| reservation_id | integer | FK, UQ, NN | → `reservations.id` (cascade delete), satu per reservasi |
| method | varchar | NULL | `manual_transfer`, `gateway`, dll. |
| provider | varchar | NULL | Penyedia gateway (mis. `midtrans`) |
| provider_order_id | varchar | NULL | ID order di provider |
| provider_transaction_id | varchar | NULL | ID transaksi di provider |
| payment_type | varchar | NULL | Tipe bayar gateway (qris, va, ewallet, dll.) |
| snap_token | varchar | NULL | Token Snap |
| snap_redirect_url | text | NULL | URL redirect Snap |
| va_number | varchar | NULL | Nomor VA |
| qr_string | text | NULL | Data/string QR |
| proof_image | varchar | NULL | Path bukti transfer (storage private) |
| status | varchar | NN | `pending`, `verified`, `rejected`, `expired`, `failed`, dll. |
| verified_at | datetime | NULL | Waktu verifikasi |
| paid_at | datetime | NULL | Waktu terkonfirmasi bayar |
| expires_at | datetime | NULL | Kedaluwarsa pembayaran (gateway) |
| gateway_payload | text/json | NULL | Payload/notifikasi gateway (jejak) |
| created_at | datetime | NULL | Dibuat |
| updated_at | datetime | NULL | Diubah |

**Indeks:** `payments_reservation_id_unique`.

### 1.8 `tickets`
E-ticket / token check-in QR.

| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID tiket |
| reservation_id | integer | FK, UQ, NN | → `reservations.id` (cascade delete) |
| unique_hash_sha256 | varchar | UQ, NN | Hash unik untuk validasi/QR |
| is_used | tinyint(1) | NN | Status sudah dipakai |
| used_at | datetime | NULL | Waktu digunakan/check-in |
| created_at | datetime | NULL | Dibuat |
| updated_at | datetime | NULL | Diubah |

**Indeks:** `tickets_reservation_id_unique`, `tickets_unique_hash_sha256_unique`.

### 1.9 `pos_transactions`
Header transaksi kasir (POS).

| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID transaksi |
| user_id | integer | FK, NN | → `users.id` (restrict delete) |
| total_amount | numeric | NN | Total transaksi |
| payment_method | varchar | NN | `cash`, `qris`, `transfer`, dll. |
| created_at | datetime | NULL | Waktu transaksi |
| updated_at | datetime | NULL | Diubah |

### 1.10 `pos_transaction_details`
Rincian item transaksi POS.

| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID detail |
| pos_transaction_id | integer | FK, NN | → `pos_transactions.id` (cascade delete) |
| product_id | integer | FK, NULL | → `products.id` (restrict delete) |
| unit_id | integer | FK, NULL | → `units.id` (set null on delete) |
| quantity | integer | NN | Jumlah |
| subtotal | numeric | NN | Subtotal baris |
| created_at | datetime | NULL | Dibuat |
| updated_at | datetime | NULL | Diubah |

---

## 2. Master & Pendukung

### 2.1 `glamping_packages`
| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID paket |
| code | varchar | UQ, NN | Kode paket |
| name | varchar | NN | Nama paket |
| duration_hours | integer | NN | Durasi (jam) |
| price | numeric | NN | Harga |
| is_active | tinyint(1) | NN | Aktif/nonaktif |
| sort_order | integer | NN | Urutan tampil |
| created_at, updated_at | datetime | NULL | Timestamp |

### 2.2 `aula_packages`
Struktur sama dengan `glamping_packages` (kode unik, nama, durasi, harga, aktif, urutan).

### 2.3 `images` (polymorphic)
| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID gambar |
| imageable_type | varchar | NN | Tipe model pemilik (Unit/Product) |
| imageable_id | integer | NN | ID model pemilik |
| path | varchar | NN | Lokasi file |
| order | integer | NULL | Urutan tampil |
| alt | varchar | NULL | Teks alternatif |
| created_at, updated_at | datetime | NULL | Timestamp |

**Indeks:** `(imageable_type, imageable_id)`, `(imageable_type, imageable_id, order)`.

### 2.4 `settings`
| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID |
| key | varchar | UQ, NN | Kunci konfigurasi |
| value | text | NULL | Nilai |
| created_at, updated_at | datetime | NULL | Timestamp |

### 2.5 `activity_logs`
Jejak aktivitas/audit request & event.

| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID log |
| user_id | integer | FK, NULL | → `users.id` (set null on delete) |
| user_name, user_role | varchar | NULL | Snapshot identitas |
| event | varchar | NULL | Jenis event |
| description | text | NULL | Deskripsi |
| subject_type, subject_id | varchar, integer | NULL | Entitas terkait (polymorphic) |
| subject_label | varchar | NULL | Label entitas |
| request_id | varchar | NULL | Korelasi request |
| ip, method, path, route | varchar | NULL | Konteks request |
| status | integer | NULL | HTTP status |
| properties | text/json | NULL | Metadata (sensitif direduksi) |
| file_name, file_mime, file_path, file_hash | varchar | NULL | Info file (jika ada) |
| file_size | integer | NULL | Ukuran file |
| user_agent | text | NULL | User agent |
| created_at | datetime | NULL | Waktu kejadian |

**Indeks:** `created_at`, `event`, `(event,created_at)`, `ip`, `path`, `request_id`, `(subject_type,subject_id)`.

### 2.6 `chatbot_messages`
| Kolom | Tipe | Ket | Keterangan |
|---|---|---|---|
| id | integer | PK, NN | ID pesan |
| session_id | varchar | NN (indexed) | Sesi percakapan |
| role | varchar | NN | `user` / `assistant` / `system` |
| content | text | NN | Isi pesan |
| user_name | varchar | NULL | Nama (jika ada) |
| meta | text/json | NULL | Metadata |
| created_at, updated_at | datetime | NULL | Timestamp |

**Indeks:** `session_id`, `(session_id, created_at)`.

---

## 3. Autentikasi & Infrastruktur

### 3.1 `personal_access_tokens` (Sanctum)
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | integer PK | ID |
| tokenable_type, tokenable_id | varchar, integer | Pemilik token (polymorphic) |
| name | text | Nama token |
| token | varchar UQ | Hash token |
| abilities | text | Hak/abilities |
| last_used_at, expires_at | datetime | Pemakaian & kedaluwarsa |
| created_at, updated_at | datetime | Timestamp |

### 3.2 `sessions`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | varchar PK | ID sesi |
| user_id | integer NULL (indexed) | Pengguna terkait |
| ip_address | varchar | IP |
| user_agent | text | User agent |
| payload | text | Data sesi |
| last_activity | integer (indexed) | Waktu aktivitas terakhir |

### 3.3 `password_reset_tokens`
`email` (PK), `token`, `created_at`.

### 3.4 Cache & Queue (framework)
- **`cache`**: `key` (PK), `value`, `expiration` (indexed)
- **`cache_locks`**: `key` (PK), `owner`, `expiration` (indexed)
- **`jobs`**: `id`, `queue` (indexed), `payload`, `attempts`, `reserved_at`, `available_at`, `created_at`
- **`job_batches`**: `id` (PK), `name`, counters, `options`, timestamps
- **`failed_jobs`**: `id`, `uuid` (UQ), `connection`, `queue`, `payload`, `exception`, `failed_at` + index `(connection,queue,failed_at)`
- **`migrations`**: `id`, `migration`, `batch`

---

## 4. Catatan Domain

- **Ketersediaan** ditentukan oleh reservasi berstatus pemblokir pada rentang `check_in/out` (dibantu indeks `reservations(unit_id, check_in_date, check_out_date)`), bukan hanya stok statis.
- **Status** `reservations` dan `payments` mengikuti alur aplikasi/gateway (transisi divalidasi di level service/controller).
- **Snapshot paket** (`package_id/name/duration_hours` di `reservations`) menjaga konsistensi histori meski master paket berubah.
- **Keamanan data**: bukti bayar manual di storage private; `activity_logs.properties` direduksi untuk data sensitif.
- **Integritas hapus**: relasi kritis memakai `cascade` (child ikut terhapus) atau `restrict`/`set null` sesuai kebutuhan histori & konsistensi (lihat FK di atas).
