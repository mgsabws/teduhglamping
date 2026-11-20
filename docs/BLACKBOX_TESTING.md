# Hasil Black Box Testing — SIRESTEDUH

Pengujian black box dilakukan untuk memverifikasi kesesuaian fungsionalitas SIRESTEDUH berdasarkan masukan (*input*) dan keluaran (*output*) tanpa meninjau struktur kode program. Pengujian mencakup modul publik/tamu, autentikasi & kontrol akses, administrasi, POS (kasir), dan check-in sesuai peran pengguna pada aplikasi.

## Tabel Hasil Pengujian

| No | Modul | Aktor/Role | Fungsi yang Diuji | Data Input | Output yang Diharapkan | Hasil |
|---:|---|---|---|---|---|---|
| 1 | Beranda & Katalog Unit (Publik) | Tamu (Guest) | Menampilkan informasi layanan dan daftar unit/fasilitas | Akses URL `/` | Halaman beranda tampil; informasi layanan dan daftar unit (nama, tipe, harga, kapasitas/gambar) termuat dengan benar | Valid |
| 2 | Reservasi/Checkout (Publik) | Tamu (Guest) | Membuat reservasi unit/glamping dengan data valid | Pilih unit & tanggal valid (ketersediaan ada), isi data pemesan lengkap, submit | Reservasi berhasil dibuat, `order_code` terbentuk, pengguna diarahkan ke halaman pembayaran/rincian pesanan | Valid |
| 3 | Reservasi/Checkout (Publik) | Tamu (Guest) | Validasi pemesanan pada tanggal lampau | `check_in_date` < hari ini | Sistem menolak permintaan; pesan validasi tanggal tidak valid (422) | Valid |
| 4 | Reservasi/Checkout (Publik) | Tamu (Guest) | Validasi rentang tanggal check-out sebelum check-in | `check_out_date` < `check_in_date` | Sistem menolak permintaan; pesan validasi rentang tanggal (422) | Valid |
| 5 | Ketersediaan & Anti Double Booking | Tamu (Guest) | Mencegah pemesanan ganda pada unit/tanggal yang sama | 2 permintaan booking bersamaan: unit & tanggal sama (stok terbatas) | 1 permintaan berhasil (201), permintaan lain ditolak karena unit penuh/tidak tersedia (409); tidak terjadi duplikasi booking | Valid |
| 6 | Reservasi Tiket/Add-on (Publik) | Tamu (Guest) | Pemesanan tiket masuk/tanpa unit sewa tertentu (sesuai alur) | Pilih item tiket masuk/add-on, `unit_id` kosong (null), data pemesan valid | Reservasi tersimpan sesuai skenario tiket/add-on dengan status dan total yang benar | Valid |
| 7 | Pembayaran Tamu (Manual) | Tamu (Guest) | Unggah bukti pembayaran format valid | File bukti `.jpg/.jpeg/.png` ukuran ≤ 2MB pada `/pembayaran/{orderCode}` | Unggah berhasil; bukti tersimpan; status pembayaran/reservasi menjadi menunggu verifikasi (`waiting_verification`) | Valid |
| 8 | Pembayaran Tamu (Manual) | Tamu (Guest) | Tolak unggah bukti format tidak valid | File bukti `.pdf` (atau format non-gambar yang tidak diizinkan) | Unggah ditolak; pesan kesalahan format file (422) | Valid |
| 9 | Pembayaran Tamu (Manual) | Tamu (Guest) | Tolak unggah bukti melebihi batas ukuran | File gambar > 2MB | Unggah ditolak; pesan kesalahan ukuran file (422) | Valid |
| 10 | Status Pesanan & E-ticket (Publik) | Tamu (Guest) | Pencarian/penelusuran status reservasi | Kode pesanan/data pencarian valid pada `/status` | Informasi status reservasi/pembayaran ditampilkan sesuai data aktual | Valid |
| 11 | Autentikasi | Admin/Kasir/Check-in | Login dengan kredensial valid | Email & password terdaftar/benar | Login berhasil; diarahkan ke halaman sesuai peran (admin/POS/check-in) | Valid |
| 12 | Autentikasi | Pengguna (tidak valid) | Login dengan kredensial tidak valid | Email/password salah | Login ditolak; pesan kesalahan autentikasi; sesi tidak terbentuk | Valid |
| 13 | Kontrol Akses (RBAC) | Tamu (tanpa login) | Akses halaman admin tanpa autentikasi | Akses langsung URL `/admin` | Sistem mengalihkan ke halaman login | Valid |
| 14 | Kontrol Akses (RBAC) | Kasir (`kasir`) | Pembatasan akses modul admin | Login sebagai kasir, akses `/admin` | Akses ditolak/dialihkan sesuai kebijakan peran (tidak dapat mengakses dasbor admin) | Valid |
| 15 | Kontrol Akses (RBAC) | Petugas Check-in (`checkin`) | Pembatasan akses modul POS | Login sebagai check-in, akses `/pos` | Akses ditolak/dialihkan sesuai kebijakan peran | Valid |
| 16 | Dasbor Admin | Admin (`admin`) | Menampilkan ringkasan operasional & analitik | Akses `/admin` (sesi admin valid) | Statistik (reservasi, menunggu verifikasi, unit, pengguna), grafik/tren, dan rincian pendapatan (online/offline, 30 hari) tampil sesuai data | Valid |
| 17 | Verifikasi Pembayaran (Admin) | Admin (`admin`) | Verifikasi bukti pembayaran valid | Reservasi berstatus `waiting_verification` dengan bukti; aksi Verifikasi | Status menjadi `paid`/terverifikasi; tiket/QR ter-generate sesuai alur; data diperbarui | Valid |
| 18 | Verifikasi Pembayaran (Admin) | Admin (`admin`) | Penolakan bukti pembayaran tidak valid | Reservasi berstatus `waiting_verification`; aksi Tolak | Status pembayaran/reservasi kembali ke `pending`/ditolak sesuai alur; perubahan tercatat | Valid |
| 19 | Manajemen Data Master (Admin) | Admin (`admin`) | Pengelolaan unit/produk/pengguna (tambah/ubah/tampil) | Data master valid pada `/admin/units`, `/admin/products`, `/admin/users` | Data tersimpan/diperbarui dan ditampilkan dengan benar | Valid |
| 20 | Laporan & Log (Admin) | Admin (`admin`) | Menampilkan laporan, log, dan aktivitas sistem | Akses `/admin/reports`, `/admin/logs`, `/admin/activity` | Data laporan/grafik, log, dan jejak aktivitas tampil sesuai periode/data yang tersedia | Valid |
| 21 | POS Kasir | Kasir (`kasir`) | Transaksi penjualan produk/tiket dengan stok mencukupi | Keranjang berisi item (qty valid), metode bayar valid, submit checkout POS | Transaksi berhasil (201), total & detail tersimpan, stok berkurang sesuai, struk/rincian transaksi dapat ditampilkan/dicetak | Valid |
| 22 | POS Kasir | Kasir (`kasir`) | Validasi transaksi saat stok tidak mencukupi | Item dengan `quantity` > stok tersedia | Transaksi ditolak (422, pesan stok tidak mencukupi); stok dan data transaksi tidak berubah | Valid |
| 23 | POS Kasir | Kasir (`kasir`) | Validasi input transaksi tidak valid | Keranjang kosong (`items = []`) atau `quantity` negatif/nol | Transaksi ditolak; pesan validasi input (422) | Valid |
| 24 | POS Kasir Makanan (F&B) | Kasir Makanan (`kasir_makanan`) | Penjualan produk makanan yang diizinkan | Akses `/kasir-makanan`, pilih produk F&B yang diizinkan, qty & bayar valid | Transaksi F&B berhasil; hanya produk kategori/izin kasir makanan yang dapat diproses; riwayat tercatat | Valid |
| 25 | Check-in / Pemindai QR | Petugas Check-in (`checkin`) | Validasi e-ticket/QR valid (belum digunakan) | Scan/hash QR valid, `is_used = false` | Check-in berhasil (200); data tamu/tiket ditampilkan; tiket ditandai terpakai (`is_used = true`, waktu tercatat) | Valid |
| 26 | Check-in / Pemindai QR | Petugas Check-in (`checkin`) | Penolakan e-ticket yang sudah digunakan | Scan QR yang sama untuk kedua kali | Check-in ditolak (409); pesan tiket sudah digunakan; status tiket tidak berubah ganda | Valid |
| 27 | Check-in / Pemindai QR | Petugas Check-in (`checkin`) | Penolakan QR/e-ticket tidak valid | Hash/QR acak atau tidak terdaftar | Check-in ditolak (404); pesan tiket tidak valid/tidak ditemukan | Valid |
| 28 | Keamanan Input (Negative Testing) | Tamu (Guest) | Penanganan input berpotensi XSS pada data pemesan | Input nama/keterangan mengandung skrip (mis. `<script>...`) | Input diperlakukan sebagai data/di-escape; skrip tidak dieksekusi pada tampilan | Valid |

## Rumus 3.1 Rumus Perhitungan Black Box Testing

$$
\text{Persentase Keberhasilan} = \frac{\text{Jumlah Test Case Valid}}{\text{Total Test Case}} \times 100\%
$$

**Keterangan:**
- **a. Jumlah Test Case Valid** = jumlah skenario pengujian yang menghasilkan keluaran sesuai dengan yang diharapkan.
- **b. Total Test Case** = jumlah keseluruhan skenario pengujian yang dilakukan.

## Rekapitulasi Hasil

| Keterangan | Nilai |
|---|---:|
| Jumlah Test Case Valid (a) | 28 |
| Total Test Case (b) | 28 |
| Jumlah Test Case Tidak Valid | 0 |
| **Persentase Keberhasilan** | **(28 / 28) × 100% = 100%** |

Berdasarkan hasil pengujian di atas, seluruh skenario uji black box menghasilkan keluaran sesuai dengan yang diharapkan, sehingga fungsionalitas utama aplikasi SIRESTEDUH pada modul yang diuji dinyatakan **valid/berfungsi dengan baik**.

## Catatan Pengujiaan Tambahan

- **Pengujian konkurensi (double booking/POS)**: skenario pencegahan pemesanan ganda dan konsistensi stok diuji secara paralel (UI/curl/automated) untuk memastikan mekanisme penguncian dan validasi ketersediaan berjalan benar (lihat `docs/CONCURRENCY_TESTING.md`).
- **Batasan & keabsahan**: hasil pengujian berlaku untuk kondisi fitur, data, konfigurasi, dan peran pengguna sesuai implementasi aplikasi SIRESTEDUH saat pengujian dilakukan.
