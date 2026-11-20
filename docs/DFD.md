# DFD (Data Flow Diagram) — SIRESTEDUH

Dokumen ini disusun ulang berdasarkan **logika aplikasi yang berjalan saat ini**: rute web/API, controller, service, job, middleware, scheduler, serta skema database. Diagram menggunakan **Mermaid** agar dapat dirender di GitHub.

Cakupan sistem:

- Situs publik: reservasi/checkout, cek ketersediaan, pembayaran manual, pembayaran Midtrans, cek status pesanan, akses e-ticket QR, dan Teduh Bot.
- Antarmuka staf: admin, kasir, kasir makanan, dan petugas check-in.
- REST API untuk ketersediaan, reservasi, pembayaran, POS, check-in, chatbot, dan administrasi.
- Integrasi eksternal: Midtrans, Telegram, Fonnte (WhatsApp), dan Gemini AI.
- Otomasi terjadwal: pembatalan reservasi pending, retensi log/activity, pembersihan cache dan token.

---

## 1. Entitas Eksternal

| Kode | Entitas | Interaksi utama dengan sistem |
|---|---|---|
| E1 | Tamu / Pengunjung | Melihat ketersediaan dan harga, membuat reservasi, memilih metode pembayaran, mengunggah bukti transfer, mengecek status pesanan, mengakses QR e-ticket, dan menggunakan chatbot/TTS |
| E2 | Admin | Login, memverifikasi/menolak/membatalkan reservasi, mengirim ulang e-ticket, mengelola master data, akun staf, gambar, pengaturan/maintenance, laporan, log, activity, dan pencarian global |
| E3 | Kasir / Kasir Makanan | Login, memuat katalog sesuai peran, membuat transaksi POS, menyewakan unit/paket, dan melihat riwayat transaksi pribadi |
| E4 | Petugas Check-in | Login, memindai/memasukkan hash QR tiket, melihat hasil validasi dan statistik check-in, serta dapat menjual tiket masuk melalui POS (tunai/QRIS) |
| E5 | Midtrans | Membuat transaksi Snap, mengembalikan token/redirect, dan mengirim notifikasi status pembayaran bertanda tangan |
| E6 | Telegram Bot API | Menerima notifikasi bukti pembayaran beserta tombol verifikasi/tolak; mengirim callback aksi kembali ke sistem |
| E7 | Fonnte (WhatsApp Gateway) | Mengirim gambar QR e-ticket dan pesan WhatsApp kepada tamu |
| E8 | Gemini AI | Menjawab prompt chatbot dan menghasilkan audio TTS |

Catatan:

- Email **bukan** kanal notifikasi pada implementasi saat ini. Email tamu hanya bersifat opsional dan dipakai sebagai data pelanggan pada transaksi Midtrans.
- Telegram, Fonnte, Midtrans, dan Gemini bersifat opsional sesuai konfigurasi environment; bila tidak dikonfigurasi, sistem memakai fallback atau menolak fitur terkait.

---

## 2. Data Store

| Kode | Data store | Tabel/file yang termasuk | Keterangan |
|---|---|---|---|
| D1 | Tamu, Reservasi & Tiket | `visitors`, `reservations`, `reservation_addons`, `tickets` | Menyimpan data tamu, pesanan, add-on, jadwal, status reservasi, serta hash QR dan status pemakaian tiket |
| D2 | Pembayaran & Bukti | `payments`, file bukti pada disk `private`, data Snap/gateway | Menyimpan status pembayaran manual/gateway, bukti transfer, token Snap, VA/QR, dan payload notifikasi |
| D3 | Master Data & Ketersediaan | `units`, `products`, `glamping_packages`, `aula_packages`, `images`, `settings`, file gambar publik | Menyimpan harga, stok, kapasitas, paket, gambar, serta pengaturan maintenance/retensi |
| D4 | Transaksi POS | `pos_transactions`, `pos_transaction_details` | Menyimpan transaksi kasir, detail item, metode bayar, dan total |
| D5 | Audit & Log | `activity_logs`, file `storage/logs/*.log` | Menyimpan jejak aktivitas/audit dan log aplikasi |
| D6 | Chatbot, Sesi & Cache | `chatbot_messages`, cache konteks bisnis/TTS | Menyimpan riwayat percakapan, metadata, dan cache jawaban suara/konteks |
| D7 | Akun & Autentikasi | `users`, `sessions`, `personal_access_tokens`, `password_reset_tokens` | Menyimpan akun staf, sesi web, dan token API |

---

## 3. DFD Level 0 — Diagram Konteks

```mermaid
flowchart LR
    E1["E1 Tamu / Pengunjung"]
    E2["E2 Admin"]
    E3["E3 Kasir / Kasir Makanan"]
    E4["E4 Petugas Check-in"]
    E5["E5 Midtrans"]
    E6["E6 Telegram Bot API"]
    E7["E7 Fonnte WhatsApp"]
    E8["E8 Gemini AI"]

    P0(("0. Sistem<br/>SIRESTEDUH"))

    E1 -->|"Data reservasi, add-on, tanggal,<br/>pilihan pembayaran, bukti transfer,<br/>kode order, pertanyaan chat/TTS"| P0
    P0 -->|"Ketersediaan, harga, order code,<br/>status pesanan, QR e-ticket,<br/>jawaban chatbot, audio TTS"| E1

    E2 -->|"Login, verifikasi/tolak/batal,<br/>CRUD master, akun, gambar,<br/>pengaturan, laporan, log"| P0
    P0 -->|"Dashboard, antrean verifikasi,<br/>laporan, log/activity,<br/>hasil pengelolaan"| E2

    E3 -->|"Login, item POS, jumlah,<br/>metode bayar, sewa unit/paket"| P0
    P0 -->|"Katalog sesuai peran, total,<br/>struk, riwayat transaksi"| E3

    E4 -->|"Login, hash/QR tiket,<br/>penjualan tiket masuk"| P0
    P0 -->|"Hasil validasi, detail tiket,<br/>statistik check-in, struk POS"| E4

    P0 -->|"Permintaan transaksi Snap"| E5
    E5 -->|"Token/redirect dan notifikasi<br/>status pembayaran bertanda tangan"| P0

    P0 -->|"Notifikasi bukti pembayaran<br/>dan tombol verifikasi/tolak"| E6
    E6 -->|"Callback aksi verifikasi/tolak"| P0

    P0 -->|"Kirim QR e-ticket WhatsApp"| E7
    E7 -->|"Status pengiriman/error"| P0

    P0 -->|"Prompt chatbot, konteks bisnis,<br/>permintaan TTS"| E8
    E8 -->|"Jawaban AI dan data audio"| P0
```

---

## 4. DFD Level 1 — Dekomposisi Proses Utama

```mermaid
flowchart TB
    %% Entitas eksternal
    E1["E1 Tamu / Pengunjung"]
    E2["E2 Admin"]
    E3["E3 Kasir / Kasir Makanan"]
    E4["E4 Petugas Check-in"]
    E5["E5 Midtrans"]
    E6["E6 Telegram Bot API"]
    E7["E7 Fonnte WhatsApp"]
    E8["E8 Gemini AI"]

    %% Proses utama
    P1(("1.0<br/>Kelola Reservasi<br/>dan Ketersediaan"))
    P2(("2.0<br/>Kelola Pembayaran,<br/>Verifikasi dan E-Ticket"))
    P3(("3.0<br/>Kelola Check-in"))
    P4(("4.0<br/>Kelola POS<br/>dan Transaksi"))
    P5(("5.0<br/>Kelola Admin, Master Data,<br/>Laporan dan Monitoring"))
    P6(("6.0<br/>Layanan Chatbot,<br/>Audit dan Otomasi"))

    %% Data store
    D1[("D1 Tamu, Reservasi dan Tiket")]
    D2[("D2 Pembayaran dan Bukti")]
    D3[("D3 Master Data dan Ketersediaan")]
    D4[("D4 Transaksi POS")]
    D5[("D5 Audit dan Log")]
    D6[("D6 Chatbot, Sesi dan Cache")]
    D7[("D7 Akun dan Autentikasi")]

    %% E1
    E1 -->|"Filter tanggal/tipe/paket,<br/>data tamu dan pesanan,<br/>kode order untuk cek status"| P1
    P1 -->|"Sisa slot, harga, paket,<br/>order code, status pesanan,<br/>akses QR e-ticket"| E1
    E1 -->|"Kode order, bukti transfer,<br/>pilihan gateway"| P2
    P2 -->|"Tagihan, instruksi bayar,<br/>status pembayaran, akses e-ticket"| E1
    E1 -->|"Pertanyaan chat dan<br/>permintaan suara"| P6
    P6 -->|"Jawaban chatbot dan audio"| E1

    %% E2
    E2 -->|"Login, verifikasi/tolak/batal,<br/>kirim ulang e-ticket"| P2
    P2 -->|"Hasil verifikasi, penolakan,<br/>status pengiriman e-ticket"| E2
    E2 -->|"Login, CRUD master, akun,<br/>gambar, pengaturan, laporan, log"| P5
    P5 -->|"Sesi, dashboard, laporan,<br/>data master, log/activity"| E2

    %% E3 / E4
    E3 -->|"Login"| P5
    P5 -->|"Sesi dan pengalihan peran"| E3
    E3 -->|"Item, qty, metode bayar,<br/>jadwal sewa unit/paket"| P4
    P4 -->|"Katalog sesuai peran, total,<br/>struk, riwayat POS"| E3

    E4 -->|"Login"| P5
    P5 -->|"Sesi dan pengalihan peran"| E4
    E4 -->|"Hash/QR tiket"| P3
    P3 -->|"Hasil validasi, detail reservasi,<br/>statistik dan riwayat check-in"| E4
    E4 -->|"Penjualan tiket masuk<br/>tunai/QRIS"| P4
    P4 -->|"Struk dan ringkasan transaksi"| E4

    %% Integrasi eksternal
    P2 <-->|"Buat transaksi Snap dan<br/>terima notifikasi status"| E5
    P2 -->|"Kirim foto bukti dan tombol<br/>verifikasi/tolak"| E6
    E6 -->|"Callback aksi verifikasi/tolak"| P2
    P2 -->|"Kirim QR e-ticket"| E7
    E7 -->|"Status/error pengiriman"| P2
    P6 <-->|"Prompt, konteks, jawaban,<br/>dan data audio"| E8

    %% Akses data store
    P1 <-->|"Baca reservasi aktif,<br/>tulis tamu/reservasi/add-on"| D1
    P1 -->|"Baca status pembayaran<br/>untuk cek status"| D2
    P1 -->|"Baca unit, produk, paket, gambar"| D3
    P1 -->|"Catat audit reservasi"| D5

    P2 <-->|"Baca/tulis reservasi dan tiket"| D1
    P2 <-->|"Baca/tulis pembayaran,<br/>bukti transfer, data gateway"| D2
    P2 -->|"Kembalikan stok add-on<br/>saat pembatalan"| D3
    P2 -->|"Catat audit pembayaran"| D5

    P3 <-->|"Baca/tulis tiket dan waktu aktual"| D1
    P3 -->|"Baca unit untuk cek konflik slot"| D3
    P3 -->|"Catat audit check-in"| D5

    P4 <-->|"Baca/tulis transaksi dan detail POS"| D4
    P4 <-->|"Baca stok/harga,<br/>kurangi stok produk/unit"| D3
    P4 -->|"Buat reservasi paket<br/>dari POS"| D1
    P4 -->|"Buat pembayaran terverifikasi<br/>dari POS"| D2
    P4 -->|"Catat audit POS"| D5

    P5 <-->|"Baca reservasi"| D1
    P5 <-->|"Baca pembayaran"| D2
    P5 <-->|"Baca/tulis master, gambar,<br/>pengaturan"| D3
    P5 <-->|"Baca transaksi POS"| D4
    P5 <-->|"Baca/hapus/unduh log dan activity"| D5
    P5 <-->|"Baca/tulis akun, sesi, token"| D7

    P6 <-->|"Baca konteks dan status,<br/>batalkan reservasi kedaluwarsa"| D1
    P6 <-->|"Baca status pembayaran,<br/>tandai pembayaran ditolak"| D2
    P6 -->|"Baca konteks bisnis<br/>dan pengaturan retensi"| D3
    P6 <-->|"Catat, baca, dan prune audit/log"| D5
    P6 <-->|"Baca/tulis riwayat chat,<br/>cache konteks dan TTS"| D6
    P6 -->|"Prune token kedaluwarsa"| D7
```

---

## 5. DFD Level 2

### 5.1 Proses 1.0 — Kelola Reservasi dan Ketersediaan

```mermaid
flowchart LR
    E1["Tamu / Pengunjung"]
    D1[("D1 Tamu, Reservasi dan Tiket")]
    D2[("D2 Pembayaran dan Bukti")]
    D3[("D3 Master Data dan Ketersediaan")]
    D5[("D5 Audit dan Log")]

    P11(("1.1<br/>Lihat Unit/Produk/Paket<br/>dan Cek Ketersediaan"))
    P12(("1.2<br/>Validasi Input dan<br/>Hitung Harga"))
    P13(("1.3<br/>Alokasi Slot/Stok<br/>dan Simpan Reservasi"))
    P14(("1.4<br/>Cek Status Pesanan<br/>dan Akses E-Ticket"))

    E1 -->|"Tanggal, tipe, paket, add-on"| P11
    D3 -->|"Unit, produk, paket, gambar, harga"| P11
    D1 -->|"Reservasi aktif yang memblokir slot"| P11
    P11 -->|"Sisa slot, ketersediaan, harga"| E1

    E1 -->|"Nama, WhatsApp, tanggal,<br/>unit/paket, add-on"| P12
    D3 -->|"Harga dan aturan paket/produk"| P12
    D1 -->|"Cek duplikasi reservasi pending"| P12
    P12 -->|"Data tervalidasi dan total dari DB"| P13

    P13 <-->|"Kunci unit, baca konflik,<br/>simpan visitor/reservasi/add-on"| D1
    P13 <-->|"Kurangi stok produk add-on"| D3
    P13 -->|"Order code, total, ringkasan"| E1
    P13 -->|"Audit reservasi.created"| D5

    E1 -->|"Kode order"| P14
    D1 -->|"Reservasi, tiket, hash QR"| P14
    D2 -->|"Status pembayaran dan bukti"| P14
    P14 -->|"Status pesanan, tautan bukti<br/>bertanda tangan, QR e-ticket"| E1
```

Catatan implementasi:

- Ketersediaan unit dihitung dari reservasi berstatus `pending`, `waiting_verification`, `paid`, dan `confirmed` yang beririsan dengan jadwal; kolom `units.stock` menjadi kapasitas.
- Reservasi hanya berisi add-on (tanpa unit) diperbolehkan selama minimal ada satu item.
- Harga dihitung ulang di server dari `units`/paket/`products`; nominal dari klien tidak dipercaya.
- Paket glamping/aula memakai durasi jam dari tabel paket dan mengalokasikan unit bertipe sama yang masih memiliki slot.
- Reservasi baru selalu berstatus `pending`; tiket QR belum dibuat pada tahap ini.

---

### 5.2 Proses 2.0 — Kelola Pembayaran, Verifikasi dan E-Ticket

```mermaid
flowchart TB
    E1["Tamu / Pengunjung"]
    E2["Admin"]
    E5["Midtrans"]
    E6["Telegram Bot API"]
    E7["Fonnte WhatsApp"]
    D1[("D1 Tamu, Reservasi dan Tiket")]
    D2[("D2 Pembayaran dan Bukti")]
    D3[("D3 Master Data dan Ketersediaan")]
    D5[("D5 Audit dan Log")]

    P21(("2.1<br/>Tampilkan Info Pembayaran<br/>dan Status Reservasi"))
    P22(("2.2<br/>Unggah Bukti Transfer Manual"))
    P23(("2.3<br/>Buat Transaksi<br/>Midtrans Snap"))
    P24(("2.4<br/>Proses Notifikasi<br/>Pembayaran Midtrans"))
    P25(("2.5<br/>Verifikasi, Tolak,<br/>atau Batalkan Reservasi"))
    P26(("2.6<br/>Terbitkan dan Kirim<br/>E-Ticket"))

    E1 -->|"Kode order"| P21
    D1 -->|"Reservasi, unit, add-on"| P21
    D2 -->|"Status, metode, bukti pembayaran"| P21
    P21 -->|"Tagihan, metode bayar,<br/>status, info gateway"| E1

    E1 -->|"Bukti transfer berupa gambar"| P22
    P22 -->|"Simpan bukti private,<br/>payment pending"| D2
    P22 -->|"Reservasi waiting_verification"| D1
    P22 -->|"Kirim foto bukti dan<br/>tombol verifikasi/tolak"| E6
    P22 -->|"Audit payment.proof_uploaded"| D5

    E1 -->|"Pilih pembayaran otomatis"| P23
    P23 -->|"Buat transaksi Snap"| E5
    E5 -->|"Token, redirect, transaksi"| P23
    P23 -->|"Simpan payment pending,<br/>snap token, kedaluwarsa"| D2
    P23 -->|"Token/redirect ke tamu"| E1
    P23 -->|"Audit payment.gateway_created"| D5

    E5 -->|"Notifikasi status bertanda tangan"| P24
    P24 -->|"Verifikasi signature,<br/>update status payment"| D2
    P24 -->|"Reservasi paid jika lunas"| D1
    P24 -->|"Trigger kirim e-ticket jika lunas"| P26
    P24 -->|"Audit status gateway"| D5

    E2 -->|"Setujui/tolak/batalkan,<br/>kirim ulang e-ticket"| P25
    E6 -->|"Callback tombol verifikasi/tolak"| P25
    P25 -->|"Payment verified/rejected"| D2
    P25 -->|"Reservasi paid/cancelled"| D1
    P25 -->|"Kembalikan stok add-on<br/>saat pembatalan"| D3
    P25 -->|"Trigger e-ticket saat verified"| P26
    P25 -->|"Hasil aksi"| E2
    P25 -->|"Audit verifikasi/pembatalan"| D5

    P26 -->|"Buat/ambil tiket SHA-256,<br/>baca data e-ticket"| D1
    P26 -->|"Kirim QR e-ticket"| E7
    E7 -->|"Status/error pengiriman"| P26
    P26 -->|"Audit eticket.sent"| D5
```

Catatan implementasi:

- Pembayaran manual menyimpan bukti di disk `private`; reservasi berubah menjadi `waiting_verification`, sedangkan pembayaran tetap `pending` sampai diverifikasi.
- Midtrans memakai signature `SHA512(order_id + status_code + gross_amount + server_key)` sebelum memproses notifikasi. Status `settlement` atau `capture` dengan `fraud_status=accept` dianggap lunas.
- Verifikasi admin/Telegram mengubah pembayaran menjadi `verified` dan reservasi menjadi `paid`; e-ticket dibuat dan dikirim melalui WhatsApp.
- Penolakan/pembatalan mengubah reservasi menjadi `cancelled`, pembayaran menjadi `rejected`, dan mengembalikan stok produk add-on yang sebelumnya dipotong.
- Pengiriman ulang e-ticket hanya diizinkan untuk reservasi berstatus `paid` atau `confirmed`.
- Pembatalan otomatis reservasi pending yang melewati batas waktu ditangani oleh proses terjadwal 6.3.

---

### 5.3 Proses 3.0 — Kelola Check-in

```mermaid
flowchart LR
    E4["Petugas Check-in"]
    D1[("D1 Tamu, Reservasi dan Tiket")]
    D3[("D3 Master Data dan Ketersediaan")]
    D5[("D5 Audit dan Log")]

    P31(("3.1<br/>Terima Hash/QR<br/>dan Cari Tiket"))
    P32(("3.2<br/>Validasi Status<br/>dan Otorisasi Tiket"))
    P33(("3.3<br/>Cek Konflik Slot Aktual<br/>dan Perbarui Waktu"))
    P34(("3.4<br/>Tandai Tiket Terpakai<br/>dan Catat Audit"))
    P35(("3.5<br/>Statistik dan<br/>Riwayat Check-in"))

    E4 -->|"Scan/input hash QR"| P31
    D1 -->|"Tiket berdasarkan hash SHA-256"| P31
    P31 -->|"Hash tervalidasi format"| P32

    P32 <-->|"Status tiket dan reservasi"| D1
    P32 -->|"Hasil invalid/used"| E4
    P32 -->|"Tiket valid"| P33

    P33 -->|"Reservasi dan unit terkait"| D1
    P33 -->|"Data unit/kapasitas"| D3
    P33 -->|"Hasil konflik slot"| E4
    P33 -->|"Konflik teratasi"| P34

    P34 -->|"is_used, used_at,<br/>waktu aktual check-in/out"| D1
    P34 -->|"Audit checkin.valid/used/conflict"| D5
    P34 -->|"Detail tamu, unit, jadwal"| E4

    E4 -->|"Filter tanggal statistik"| P35
    D1 -->|"Tiket dengan used_at"| P35
    P35 -->|"Jumlah check-in harian,<br/>total scan, tren"| E4
```

Catatan implementasi:

- Hash tiket harus tepat 64 karakter (`unique_hash_sha256`), dan hanya petugas berperan `checkin` yang lolos otorisasi.
- Tiket sekali pakai: bila `is_used` sudah `true`, sistem mengembalikan status `used`.
- Untuk paket, waktu selesai aktual = waktu scan + durasi paket; untuk non-paket memakai jadwal check-out reservasi. Sistem menolak check-in jika unit masih bentrok pada rentang aktual tersebut.
- Check-in **tidak** mengubah status reservasi. Perubahan yang terjadi adalah `tickets.is_used`, `tickets.used_at`, serta penyesuaian `check_in_time`/`check_out_time` reservasi.

---

### 5.4 Proses 4.0 — Kelola POS dan Transaksi

```mermaid
flowchart LR
    E3["Kasir / Kasir Makanan"]
    E4["Petugas Check-in"]
    D1[("D1 Tamu, Reservasi dan Tiket")]
    D2[("D2 Pembayaran dan Bukti")]
    D3[("D3 Master Data dan Ketersediaan")]
    D4[("D4 Transaksi POS")]
    D5[("D5 Audit dan Log")]

    P41(("4.1<br/>Muat Katalog POS<br/>Sesuai Peran"))
    P42(("4.2<br/>Validasi Item, Stok,<br/>Slot dan Metode Bayar"))
    P43(("4.3<br/>Simpan Transaksi POS<br/>dan Dampak Data"))
    P44(("4.4<br/>Riwayat, Ringkasan,<br/>dan Item Terjual"))

    E3 -->|"Permintaan katalog"| P41
    E4 -->|"Permintaan tiket masuk"| P41
    D3 -->|"Produk, unit, paket, gambar"| P41
    P41 -->|"Katalog sesuai peran,<br/>paket dan ketersediaan"| E3
    P41 -->|"Katalog tiket masuk"| E4

    E3 -->|"Item, qty, metode bayar,<br/>jadwal, nama tamu"| P42
    E4 -->|"Item tiket, qty,<br/>tunai/QRIS"| P42
    D3 -->|"Stok, harga, aturan produk"| P42
    D1 -->|"Ketersediaan slot paket<br/>glamping/aula"| P42
    P42 -->|"Item valid dan total"| P43

    P43 -->|"Simpan transaksi dan detail"| D4
    P43 -->|"Kurangi stok produk/unit"| D3
    P43 -->|"Buat reservasi paket<br/>status confirmed"| D1
    P43 -->|"Buat payment terverifikasi<br/>untuk reservasi paket"| D2
    P43 -->|"Audit pos.checkout"| D5
    P43 -->|"Struk dan total transaksi"| E3
    P43 -->|"Struk tiket masuk"| E4

    E3 -->|"Filter periode"| P44
    E4 -->|"Filter periode"| P44
    D4 -->|"Transaksi milik kasir<br/>dan detail item"| P44
    P44 -->|"Riwayat, rekap per metode,<br/>item terjual"| E3
    P44 -->|"Riwayat/ringkasan"| E4
```

Catatan implementasi:

- `kasir` dapat menjual produk POS dan menyewakan unit; `kasir_makanan` hanya produk dengan `for_kasir_makanan = true`; `checkin` hanya produk kategori `tiket_masuk` dan hanya menerima tunai/QRIS.
- Sewa glamping/aula dari POS selalu membuat reservasi baru berstatus `confirmed` beserta pembayaran berstatus `verified`, lalu mencatat detail POS.
- Penjualan produk mengurangi `products.stock`; sewa unit non-paket mengurangi `units.stock`.
- Riwayat POS hanya menampilkan transaksi milik kasir yang sedang login pada rentang tanggal yang dipilih.

---

### 5.5 Proses 5.0 — Kelola Admin, Master Data, Laporan dan Monitoring

```mermaid
flowchart TB
    E2["Admin"]
    D1[("D1 Tamu, Reservasi dan Tiket")]
    D2[("D2 Pembayaran dan Bukti")]
    D3[("D3 Master Data dan Ketersediaan")]
    D4[("D4 Transaksi POS")]
    D5[("D5 Audit dan Log")]
    D7[("D7 Akun dan Autentikasi")]

    P51(("5.1<br/>Autentikasi, Sesi/Token,<br/>dan Otorisasi Peran"))
    P52(("5.2<br/>Kelola Master Unit, Produk,<br/>Paket, dan Gambar"))
    P53(("5.3<br/>Kelola Akun Staf<br/>dan Reset Password"))
    P54(("5.4<br/>Kelola Pengaturan<br/>dan Mode Maintenance"))
    P55(("5.5<br/>Monitoring Log Aplikasi<br/>dan Activity"))
    P56(("5.6<br/>Dashboard, Laporan,<br/>dan Pencarian Global"))

    E2 -->|"Kredensial login"| P51
    P51 <-->|"Akun, sesi, token API"| D7
    P51 -->|"Sesi/token dan redirect peran"| E2
    P51 -->|"Audit login/logout"| D5

    E2 -->|"CRUD unit/produk/paket,<br/>upload/hapus gambar, stok"| P52
    P52 <-->|"Baca/tulis unit, produk,<br/>paket, gambar"| D3
    P52 -->|"Hasil pengelolaan dan validasi"| E2
    P52 -->|"Audit master data"| D5

    E2 -->|"CRUD akun staf,<br/>reset password"| P53
    P53 <-->|"Baca/tulis akun staf"| D7
    P53 -->|"Hasil pengelolaan akun"| E2
    P53 -->|"Audit akun"| D5

    E2 -->|"Status maintenance, pesan,<br/>pengaturan operasional"| P54
    P54 <-->|"Baca/tulis settings"| D3
    P54 -->|"Status pengaturan"| E2
    P54 -->|"Audit perubahan maintenance"| D5

    E2 -->|"Lihat/unduh/hapus log,<br/>activity, atur retensi"| P55
    P55 <-->|"Baca/hapus activity,<br/>baca file log"| D5
    P55 <-->|"Retensi log/activity"| D3
    P55 -->|"Log, activity, hasil aksi"| E2

    E2 -->|"Filter periode, kata kunci,<br/>permintaan dashboard"| P56
    D1 -->|"Reservasi dan tiket"| P56
    D2 -->|"Pembayaran dan antrean verifikasi"| P56
    D3 -->|"Unit, produk, paket"| P56
    D4 -->|"Transaksi POS dan kasir"| P56
    D5 -->|"Aktivitas dan audit"| P56
    D7 -->|"Akun staf"| P56
    P56 -->|"Dashboard analitik, laporan<br/>online/POS, pencarian global"| E2
```

Catatan implementasi:

- Antarmuka admin/kasir/check-in memakai sesi web; endpoint `/api/auth/login` menerbitkan Bearer token untuk kebutuhan API, sedangkan endpoint administrasi memakai sesi dan middleware `role`.
- Middleware maintenance memblokir seluruh pengguna non-admin, kecuali halaman login. API mengembalikan HTTP 503.
- Laporan menggabungkan reservasi `paid`/`confirmed` dan transaksi POS; dashboard menampilkan pendapatan online/offline, metode bayar, kasir, dan tren harian.
- Activity log mencatat request HTTP, mutasi, login/logout, dan event bisnis. Retensi log/activity, pembersihan cache, dan prune token dijalankan oleh scheduler (proses 6.3).

---

### 5.6 Proses 6.0 — Layanan Chatbot, Audit dan Otomasi

```mermaid
flowchart TB
    E1["Tamu / Pengunjung"]
    E8["Gemini AI"]
    D1[("D1 Tamu, Reservasi dan Tiket")]
    D2[("D2 Pembayaran dan Bukti")]
    D3[("D3 Master Data dan Ketersediaan")]
    D5[("D5 Audit dan Log")]
    D6[("D6 Chatbot, Sesi dan Cache")]
    D7[("D7 Akun dan Autentikasi")]

    P61(("6.1<br/>Proses Chatbot<br/>dan TTS"))
    P62(("6.2<br/>Otomasi Reservasi<br/>Pending Kedaluwarsa"))
    P63(("6.3<br/>Retensi dan Pembersihan<br/>Log, Cache, Token"))

    %% 6.1 Chatbot
    E1 -->|"Pertanyaan, riwayat, session_id,<br/>teks untuk TTS"| P61
    P61 <-->|"Riwayat chat, metadata,<br/>cache konteks/TTS"| D6
    P61 -->|"Baca konteks bisnis,<br/>harga, stok, fasilitas"| D3
    P61 -->|"Baca ketersediaan dan<br/>status reservasi"| D1
    P61 -->|"Baca status pembayaran"| D2
    P61 <-->|"Prompt, konteks, jawaban,<br/>data audio"| E8
    P61 -->|"Jawaban chatbot atau<br/>audio WAV, fallback"| E1
    P61 -->|"Audit interaksi chatbot"| D5

    %% 6.2 Expiry
    P62 -->|"Cari reservasi pending<br/>melewati batas waktu"| D1
    P62 -->|"Reservasi cancelled"| D1
    P62 -->|"Payment rejected"| D2
    P62 -->|"Kembalikan stok add-on"| D3
    P62 -->|"Audit pembatalan otomatis"| D5

    %% 6.3 Retention
    P63 -->|"Baca pengaturan retensi<br/>activity dan log"| D3
    P63 -->|"Prune activity_logs<br/>dan file log"| D5
    P63 -->|"Prune cache kedaluwarsa<br/>dan cache chatbot/TTS"| D6
    P63 -->|"Prune token kedaluwarsa"| D7
```

Catatan implementasi:

- Chatbot memakai Gemini jika `GEMINI_API_KEY` tersedia; jika gagal/tidak dikonfigurasi, sistem memakai FAQ berbasis data DB. Jawaban ketersediaan dan status pesanan dihitung dari sumber data yang sama dengan reservasi.
- TTS memakai Gemini dan mengembalikan WAV; hasil disimpan di cache per teks/model/voice. Jika gagal, klien memakai suara cadangan browser.
- `reservations:expire-pending` berjalan setiap menit dan membatalkan reservasi `pending` yang lebih lama dari 1 jam (default), mengembalikan stok add-on, dan menandai pembayaran `rejected`.
- Scheduler juga menjalankan prune activity (03:00), prune file log (03:05), prune token Sanctum (03:10), prune cache kedaluwarsa (03:15), dan pembersihan cache berkala.

---

## 6. Aturan Status yang Tercermin pada Aliran Data

### 6.1 Status reservasi (`reservations.status`)

| Status | Makna | Titik masuk utama |
|---|---|---|
| `pending` | Reservasi dibuat, belum ada bukti/tidak menunggu verifikasi | Proses 1.3 |
| `waiting_verification` | Bukti transfer manual sudah diunggah | Proses 2.2 |
| `paid` | Pembayaran terverifikasi (manual/admin/Telegram/Midtrans) | Proses 2.4 dan 2.5 |
| `confirmed` | Reservasi terkonfirmasi, termasuk pembelian paket melalui POS | Proses 4.3 |
| `cancelled` | Dibatalkan admin/Telegram atau kedaluwarsa otomatis | Proses 2.5 dan 6.2 |

### 6.2 Status pembayaran (`payments.status`)

| Status | Makna |
|---|---|
| `pending` | Menunggu pembayaran/verifikasi |
| `waiting_verification` | Nilai yang didukung skema untuk alur verifikasi pembayaran |
| `verified` | Pembayaran diterima |
| `rejected` | Pembayaran ditolak atau reservasi dibatalkan |
| `expired` | Transaksi gateway kedaluwarsa |
| `failed` | Transaksi gateway gagal/deny/cancel/failure |

### 6.3 Tiket (`tickets`)

- Tiket dibuat saat pembayaran terverifikasi (`ensureTicket`), bukan saat reservasi dibuat.
- `is_used` dan `used_at` diubah oleh proses check-in.
- Hash `unique_hash_sha256` menjadi identitas QR dan dipakai untuk endpoint gambar QR serta validasi check-in.
- Check-in tidak menambah status reservasi baru; status reservasi tetap `paid`/`confirmed`.

---

## 7. Keterangan Kelengkapan DFD

- **Level 0 (Konteks):** menggambarkan SIRESTEDUH sebagai satu proses dengan delapan entitas eksternal dan aliran data utama.
- **Level 1:** mendekomposisi sistem menjadi enam proses utama: reservasi/ketersediaan, pembayaran/verifikasi/e-ticket, check-in, POS, administrasi/laporan, serta chatbot/audit/otomasi.
- **Level 2:** merinci seluruh proses utama beserta subproses, data store, dan entitas yang terlibat.
- **Audit:** setiap proses bisnis menulis ke D5 melalui `LogActivity`/`AuditLogger`; aktivitas dan file log dibaca, diunduh, dihapus, atau dipangkas sesuai retensi oleh proses 5.5 dan 6.3.
- **Keamanan aliran data:** bukti pembayaran berada di disk private (akses admin atau URL bertanda tangan), gambar unit/produk berada di disk publik, dan akses staf dibatasi middleware peran.
- **Integrasi opsional:** Midtrans, Telegram, Fonnte, dan Gemini hanya aktif bila konfigurasi environment tersedia; kekurangan konfigurasi tidak mengubah struktur data store, tetapi mengubah jalur eksternal yang dipakai.
