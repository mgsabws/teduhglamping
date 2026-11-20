# ERD (Entity Relationship Diagram) — SIRESTEDUH

Diagram relasi entitas berdasarkan **skema database, migration, model Eloquent, dan alur aplikasi saat ini**.

> Render otomatis di GitHub (Mermaid). Garis penuh (`--`) menandai relasi dengan foreign key langsung; garis putus-putus (`..`) menandai relasi opsional, polymorphic, atau logis tanpa foreign key.

---

## 1. ERD Utama

```mermaid
erDiagram
    USERS ||--o{ POS_TRANSACTIONS : "mencatat"
    USERS |o..o{ ACTIVITY_LOGS : "aktivitas user (opsional)"
    USERS ||..o{ PERSONAL_ACCESS_TOKENS : "memiliki token API (polymorphic)"
    USERS |o..o{ SESSIONS : "sesi web (tanpa FK)"

    VISITORS ||--o{ RESERVATIONS : "membuat"

    UNITS |o..o{ RESERVATIONS : "dipesan (opsional)"
    UNITS |o..o{ POS_TRANSACTION_DETAILS : "disewa (opsional)"
    UNITS ||..o{ IMAGES : "memiliki gambar (polymorphic)"

    PRODUCTS ||--o{ RESERVATION_ADDONS : "dipilih sebagai add-on"
    PRODUCTS |o..o{ POS_TRANSACTION_DETAILS : "dijual (opsional)"
    PRODUCTS ||..o{ IMAGES : "memiliki gambar (polymorphic)"

    RESERVATIONS ||--o{ RESERVATION_ADDONS : "memiliki"
    RESERVATIONS ||--o| PAYMENTS : "memiliki"
    RESERVATIONS ||--o| TICKETS : "menghasilkan"

    GLAMPING_PACKAGES |o..o{ RESERVATIONS : "package_id = code (logis)"
    AULA_PACKAGES |o..o{ RESERVATIONS : "package_id = code (logis)"

    POS_TRANSACTIONS ||--o{ POS_TRANSACTION_DETAILS : "memiliki"

    USERS {
      bigint id PK
      string name
      string email UK
      timestamp email_verified_at
      string password
      string role
      string remember_token
      datetime created_at
      datetime updated_at
    }

    SESSIONS {
      string id PK
      bigint user_id
      string ip_address
      text user_agent
      longtext payload
      integer last_activity
    }

    PERSONAL_ACCESS_TOKENS {
      bigint id PK
      string tokenable_type
      bigint tokenable_id
      text name
      string token UK
      text abilities
      timestamp last_used_at
      timestamp expires_at
      datetime created_at
      datetime updated_at
    }

    VISITORS {
      bigint id PK
      string name
      string whatsapp_number
      string email
      datetime created_at
      datetime updated_at
    }

    UNITS {
      bigint id PK
      string name
      string type
      decimal price
      integer capacity
      integer stock
      text description
      datetime created_at
      datetime updated_at
    }

    PRODUCTS {
      bigint id PK
      string name
      string category
      decimal price
      string type
      integer stock
      boolean for_kasir_makanan
      datetime created_at
      datetime updated_at
    }

    RESERVATIONS {
      bigint id PK
      string order_code UK
      bigint visitor_id FK
      bigint unit_id FK
      string package_id
      string package_name
      integer package_duration_hours
      date check_in_date
      time check_in_time
      date check_out_date
      time check_out_time
      decimal total_price
      string status
      datetime created_at
      datetime updated_at
    }

    RESERVATION_ADDONS {
      bigint id PK
      bigint reservation_id FK
      bigint product_id FK
      integer quantity
      decimal price
      datetime created_at
      datetime updated_at
    }

    PAYMENTS {
      bigint id PK
      bigint reservation_id FK
      string method
      string provider
      string provider_order_id
      string provider_transaction_id
      string payment_type
      string snap_token
      text snap_redirect_url
      string va_number
      text qr_string
      string proof_image
      string status
      timestamp verified_at
      timestamp paid_at
      timestamp expires_at
      json gateway_payload
      datetime created_at
      datetime updated_at
    }

    TICKETS {
      bigint id PK
      bigint reservation_id FK
      string unique_hash_sha256 UK
      boolean is_used
      timestamp used_at
      datetime created_at
      datetime updated_at
    }

    POS_TRANSACTIONS {
      bigint id PK
      bigint user_id FK
      decimal total_amount
      string payment_method
      datetime created_at
      datetime updated_at
    }

    POS_TRANSACTION_DETAILS {
      bigint id PK
      bigint pos_transaction_id FK
      bigint product_id FK
      bigint unit_id FK
      integer quantity
      decimal subtotal
      datetime created_at
      datetime updated_at
    }

    IMAGES {
      bigint id PK
      string imageable_type
      bigint imageable_id
      string path
      integer order
      string alt
      datetime created_at
      datetime updated_at
    }

    GLAMPING_PACKAGES {
      bigint id PK
      string code UK
      string name
      integer duration_hours
      decimal price
      json includes
      json facilities
      text requirements
      text notes
      boolean is_active
      integer sort_order
      datetime created_at
      datetime updated_at
    }

    AULA_PACKAGES {
      bigint id PK
      string code UK
      string name
      integer duration_hours
      decimal price
      boolean is_active
      integer sort_order
      datetime created_at
      datetime updated_at
    }

    ACTIVITY_LOGS {
      bigint id PK
      bigint user_id FK
      string user_name
      string user_role
      string event
      text description
      string subject_type
      bigint subject_id
      string subject_label
      string request_id
      string ip
      string method
      string path
      string route
      integer status
      json properties
      string file_name
      string file_mime
      bigint file_size
      string file_path
      string file_hash
      text user_agent
      datetime created_at
    }

    CHATBOT_MESSAGES {
      bigint id PK
      string session_id
      string role
      text content
      string user_name
      json meta
      datetime created_at
      datetime updated_at
    }

    SETTINGS {
      bigint id PK
      string key UK
      text value
      datetime created_at
      datetime updated_at
    }
```

---

## 2. Relasi dan Kardinalitas

| Relasi | Kardinalitas | Foreign key / perilaku | Penjelasan |
|---|---|---|---|
| Visitor — Reservation | 1 : N | `reservations.visitor_id` → `visitors.id`, cascade on delete | Satu tamu dapat membuat banyak reservasi; data tamu di-`updateOrCreate` berdasarkan nomor WhatsApp |
| Unit — Reservation | 0..1 : N | `reservations.unit_id` → `units.id`, restrict on delete | Satu unit dapat dipakai banyak reservasi; reservasi add-on-only boleh tanpa unit |
| Reservation — Reservation Addon | 1 : N | `reservation_addons.reservation_id` → `reservations.id`, cascade on delete | Detail produk tambahan beserta harga saat dipesan |
| Product — Reservation Addon | 1 : N | `reservation_addons.product_id` → `products.id`, restrict on delete | Produk add-on yang dipilih pada reservasi |
| Reservation — Payment | 1 : 0..1 | `payments.reservation_id` → `reservations.id`, **unique**, cascade on delete | Maksimal satu pembayaran per reservasi |
| Reservation — Ticket | 1 : 0..1 | `tickets.reservation_id` → `reservations.id`, **unique**, cascade on delete | E-ticket dibuat saat pembayaran terverifikasi |
| Glamping Package — Reservation | 0..1 : N (logis) | `reservations.package_id` = `glamping_packages.code` | **Tanpa foreign key**; hanya berlaku untuk reservasi unit bertipe glamping |
| Aula Package — Reservation | 0..1 : N (logis) | `reservations.package_id` = `aula_packages.code` | **Tanpa foreign key**; hanya berlaku untuk reservasi unit bertipe aula |
| User — Pos Transaction | 1 : N | `pos_transactions.user_id` → `users.id`, restrict on delete | Kasir/petugas yang mencatat transaksi POS |
| Pos Transaction — Pos Transaction Detail | 1 : N | `pos_transaction_details.pos_transaction_id` → `pos_transactions.id`, cascade on delete | Satu transaksi terdiri dari banyak baris item |
| Product — Pos Transaction Detail | 0..1 : N | `pos_transaction_details.product_id` → `products.id`, restrict on delete | Detail transaksi dapat berupa produk |
| Unit — Pos Transaction Detail | 0..1 : N | `pos_transaction_details.unit_id` → `units.id`, null on delete | Detail transaksi dapat berupa sewa unit; unit yang dihapus membuat kolom menjadi null |
| Unit — Image | 1 : N (polymorphic) | `images.imageable_type/id`, tanpa FK fisik | Gambar unit disimpan di disk publik |
| Product — Image | 1 : N (polymorphic) | `images.imageable_type/id`, tanpa FK fisik | Gambar produk disimpan di disk publik |
| User — Activity Log | 1 : N (opsional) | `activity_logs.user_id` → `users.id`, null on delete | Log tetap tersimpan meskipun akun dihapus; tamu dapat memiliki `user_id = null` |
| User — Personal Access Token | 1 : N (polymorphic) | `personal_access_tokens.tokenable_type/id`, tanpa FK fisik | Saat ini hanya digunakan oleh model `User` untuk API Bearer token |
| User — Session | 1 : N (opsional) | `sessions.user_id`, index tanpa FK | Sesi web Laravel; tamu publik tidak memiliki sesi akun staf |

Catatan relasi:

- Satu reservasi hanya boleh memakai **satu paket**: `package_id` merujuk ke `glamping_packages.code` **atau** `aula_packages.code`, tidak keduanya.
- `reservations` **tidak** menyimpan foreign key ke `pos_transactions`. Reservasi yang dibuat dari POS hanya dapat dikenali dari `order_code` berawalan `POS-`, bukan dari relasi database.
- `images` bersifat polymorphic; saat ini hanya `Unit` dan `Product` yang memakai relasi `images()`.
- `activity_logs.subject_type`/`subject_id` bersifat polymorphic ke model bisnis (mis. reservasi, pembayaran, unit, produk) tanpa foreign key fisik.

---

## 3. Detail Atribut Penting

### 3.1 `users`

- `role` berupa string: `admin`, `kasir`, `kasir_makanan`, `checkin`.
- `password` disimpan sebagai hash.
- `email_verified_at` dan `remember_token` berasal dari tabel autentikasi Laravel.

### 3.2 `visitors`

- `whatsapp_number` **nullable** karena pembelian walk-in dari POS dapat membuat visitor tanpa nomor WhatsApp.
- Nomor WhatsApp tamu online dinormalisasi ke format `62...` sebelum disimpan.
- `email` opsional, hanya dipakai sebagai data pelanggan pada transaksi Midtrans.

### 3.3 `units`

- `type`: `glamping`, `aula`, atau `alat_wisata`.
- `stock` menjadi kapasitas unit untuk perhitungan ketersediaan berbasis overlap jadwal, bukan sekadar sisa stok statis.
- Unit yang sudah memiliki riwayat reservasi/detail POS tidak dapat dihapus (restrict).

### 3.4 `products`

- `category`: `tiket_masuk`, `makanan`, `minuman`, `souvenir`, `baju_merchandise`, `produk_umkm`.
- `type`: `addon` (produk tambahan reservasi) atau `pos` (dijual melalui kasir).
- `for_kasir_makanan` menentukan apakah produk boleh dijual oleh peran `kasir_makanan`.
- Produk yang sudah memiliki riwayat add-on/detail POS tidak dapat dihapus (restrict).

### 3.5 `reservations`

- `order_code` unik: `SIRES-XXXXXXXX` untuk pesanan online dan `POS-XXXXXXXX` untuk reservasi paket yang dibuat dari POS.
- `status`: `pending`, `waiting_verification`, `paid`, `confirmed`, `cancelled`.
- `package_id`, `package_name`, dan `package_duration_hours` menyalin informasi paket untuk menjaga riwayat meskipun paket master berubah.
- `check_in_time` dan `check_out_time` disimpan sebagai `time`; waktu aktual dapat diperbarui saat check-in.
- Ketersediaan memblokir reservasi berstatus `pending`, `waiting_verification`, `paid`, dan `confirmed`.

### 3.6 `payments`

- `reservation_id` unik sehingga hubungannya satu-ke-satu opsional.
- `method`: `manual_transfer` atau `gateway`.
- `provider`: mis. `midtrans`.
- `status`: `pending`, `waiting_verification`, `verified`, `rejected`, `expired`, `failed`.
- `proof_image` menyimpan path bukti transfer pada disk `private`; nullable untuk pembayaran gateway.
- `snap_token`, `snap_redirect_url`, `va_number`, `qr_string`, `paid_at`, `expires_at`, dan `gateway_payload` menyimpan data integrasi Midtrans.
- `verified_at` diisi saat admin/Telegram/gateway mengonfirmasi pembayaran.

### 3.7 `tickets`

- `unique_hash_sha256` unik sepanjang 64 karakter dan menjadi identitas QR e-ticket.
- `is_used` dan `used_at` menandai tiket yang sudah dipakai check-in.
- Tiket dibuat melalui `Reservation::ensureTicket()` saat pembayaran diverifikasi, bukan saat reservasi dibuat.

### 3.8 `pos_transactions` dan `pos_transaction_details`

- `payment_method` berupa string: `cash`, `qris`, `transfer`, atau metode lain yang dikirim kasir.
- Setiap detail transaksi harus merujuk ke `product_id` atau `unit_id` (validasi aplikasi), meskipun secara database keduanya nullable.
- Transaksi POS dapat membuat reservasi paket glamping/aula berstatus `confirmed` beserta pembayaran `verified`, tetapi tidak ada kolom FK yang menghubungkan `pos_transactions` ke `reservations`.

### 3.9 `glamping_packages` dan `aula_packages`

- `code` unik dan menjadi nilai yang disalin ke `reservations.package_id`.
- `duration_hours` menentukan jam selesai paket.
- `is_active` dan `sort_order` mengatur paket yang ditampilkan pada checkout/POS.
- `glamping_packages` memiliki field tambahan `includes`, `facilities`, `requirements`, dan `notes` (JSON/teks).

### 3.10 `activity_logs`

- Mencatat request HTTP, mutasi, login/logout, event bisnis, dan metadata file.
- `user_id` nullable untuk aktivitas tamu/guest; `user_name` dan `user_role` disalin agar tetap terbaca setelah akun berubah.
- `subject_type` dan `subject_id` bersifat polymorphic tanpa foreign key.
- `properties` menyimpan detail tambahan yang sudah disanitasi (password/token disensor).
- `created_at` menjadi dasar retensi activity log.

### 3.11 `chatbot_messages`

- `session_id` mengelompokkan percakapan chatbot, tetapi bukan foreign key ke tabel sesi Laravel.
- `role`: `user` atau `bot`.
- `meta` menyimpan metadata tambahan seperti sumber pesan dan pertanyaan terkait.
- Tidak memiliki relasi langsung ke `reservations` atau `visitors`.

### 3.12 `settings`

- Struktur key-value: `maintenance_mode`, `maintenance_message`, `activity_retention_days`, `log_retention_days`, dan `dashboard_widgets`.
- Tidak memiliki relasi ke tabel lain.

---

## 4. Tabel Pendukung yang Tidak Digambarkan

Tabel berikut adalah infrastruktur Laravel dan tidak menjadi entitas bisnis pada ERD:

| Tabel | Fungsi |
|---|---|
| `password_reset_tokens` | Token reset password bawaan Laravel; tidak memiliki foreign key ke `users` dan tidak dipakai oleh alur reset password admin saat ini |
| `cache`, `cache_locks` | Cache database untuk konteks chatbot, TTS, dan lock operasional |
| `jobs`, `job_batches`, `failed_jobs` | Antrean job Laravel (mis. pengiriman e-ticket/notifikasi) |
| `migrations` | Riwayat migration |
