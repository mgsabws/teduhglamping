# Diagram Konteks dan Diagram Berjenjang — SIRESTEDUH

Dokumen ini menyajikan **Diagram Konteks** (batas sistem & entitas eksternal) dan **Diagram Berjenjang** (dekomposisi proses bertingkat) untuk sistem **SIRESTEDUH**. Diagram menggunakan Mermaid.

---

## 1. Diagram Konteks

Diagram konteks menggambarkan sistem SIRESTEDUH sebagai satu proses tunggal yang berinteraksi dengan entitas eksternal.

```mermaid
flowchart LR
    E1[Tamu / Pengunjung]
    E2[Admin]
    E3[Kasir / Kasir Makanan]
    E4[Petugas Check-in]
    E5[Midtrans]
    E6[Layanan Notifikasi\nTelegram / Fonnte / Email]
    E7[Gemini AI]

    P0((0. Sistem SIRESTEDUH))

    E1 -- Data reservasi, pilihan unit/paket/addon,\nbukti bayar, order code, pesan chat --> P0
    P0 -- Info ketersediaan & harga, rincian pesanan,\ninstruksi/status pembayaran, e-ticket QR,\nhasil cek status, respons chat/TTS --> E1

    E2 -- Kredensial login, data master & pengaturan,\nverifikasi/tolak/batal, permintaan laporan --> P0
    P0 -- Dashboard & analitik, data reservasi/pembayaran,\nlaporan, log/audit, status operasional --> E2

    E3 -- Kredensial login, data transaksi POS\n(item, qty, pembayaran) --> P0
    P0 -- Data produk/unit, konfirmasi & ringkasan\ntransaksi, riwayat POS --> E3

    E4 -- Kredensial login, hash/QR tiket --> P0
    P0 -- Hasil validasi, detail tiket/reservasi,\nstatus check-in & riwayat --> E4

    P0 -- Permintaan pembuatan transaksi Snap --> E5
    E5 -- Token/redirect pembayaran,\nnotifikasi status (signed callback) --> P0

    P0 -- Notifikasi verifikasi, e-ticket,\npesan status operasional --> E6
    E6 -- Webhook/callback aksi\n(misal Telegram) --> P0

    P0 -- Prompt/permintaan jawaban atau TTS --> E7
    E7 -- Respons AI / data suara --> P0
```

### Keterangan Entitas Eksternal

| Kode | Entitas | Peran/Interaksi Utama |
|---|---|---|
| E1 | Tamu / Pengunjung | Melakukan reservasi, unggah bukti bayar/pilih gateway, cek status pesanan, menerima e-ticket, menggunakan chatbot |
| E2 | Admin | Mengelola master data & pengaturan, verifikasi pembayaran, monitoring, laporan, audit, maintenance |
| E3 | Kasir / Kasir Makanan | Mencatat transaksi POS penjualan tiket/produk (termasuk F&B sesuai hak akses) |
| E4 | Petugas Check-in | Memvalidasi/memindai e-ticket QR dan mencatat kehadiran/check-in |
| E5 | Midtrans | Payment gateway untuk pembuatan transaksi dan notifikasi status pembayaran otomatis |
| E6 | Layanan Notifikasi | Kanal pengiriman pesan/e-ticket dan penerimaan callback sesuai konfigurasi (Telegram/Fonnte/Email) |
| E7 | Gemini AI | Layanan chatbot dan TTS (opsional, bila dikonfigurasi) |

---

## 2. Diagram Berjenjang

Diagram berjenjang menunjukkan dekomposisi sistem dari proses tingkat atas ke subproses yang lebih rinci.

### 2.1 Hierarki Dekomposisi Proses

```mermaid
flowchart TB
    P0["0. Sistem SIRESTEDUH"]

    P0 --> P1["1.0 Kelola Reservasi & Ketersediaan"]
    P0 --> P2["2.0 Kelola Pembayaran & E-Ticket"]
    P0 --> P3["3.0 Kelola Check-in"]
    P0 --> P4["4.0 Kelola POS & Transaksi"]
    P0 --> P5["5.0 Kelola Admin, Master Data & Laporan"]
    P0 --> P6["6.0 Kelola Chatbot, Notifikasi & Audit"]

    P1 --> P11["1.1 Lihat Unit/Produk & Cek Ketersediaan"]
    P1 --> P12["1.2 Validasi Input & Hitung Harga"]
    P1 --> P13["1.3 Alokasi Slot & Simpan Reservasi"]
    P1 --> P14["1.4 Tampilkan Status Pesanan"]

    P2 --> P21["2.1 Tampilkan Info Pembayaran"]
    P2 --> P22["2.2 Unggah Bukti Transfer Manual"]
    P2 --> P23["2.3 Proses Pembayaran Gateway (Midtrans)"]
    P2 --> P24["2.4 Verifikasi / Tolak / Aksi Notifikasi"]
    P2 --> P25["2.5 Terbitkan & Kirim E-Ticket"]

    P3 --> P31["3.1 Terima & Validasi QR/Hash Tiket"]
    P3 --> P32["3.2 Perbarui Status Check-in"]
    P3 --> P33["3.3 Tampilkan Hasil & Riwayat Check-in"]

    P4 --> P41["4.1 Kelola Sesi & Pilih Item POS"]
    P4 --> P42["4.2 Hitung & Simpan Transaksi POS"]
    P4 --> P43["4.3 Tampilkan Ringkasan & Riwayat"]

    P5 --> P51["5.1 Autentikasi & Otorisasi Admin"]
    P5 --> P52["5.2 Kelola Master Data & Pengaturan"]
    P5 --> P53["5.3 Kelola Reservasi & Pembayaran (Admin)"]
    P5 --> P54["5.4 Laporan, Dashboard & Monitoring"]
    P5 --> P55["5.5 Kelola Maintenance, Log & Aktivitas"]

    P6 --> P61["6.1 Proses Permintaan Chatbot / TTS"]
    P6 --> P62["6.2 Proses Pengiriman Notifikasi & Webhook"]
    P6 --> P63["6.3 Pencatatan Audit & Retensi Data Operasional"]
```

### 2.2 Level 1 — Dekomposisi Proses Utama

```mermaid
flowchart TB
    E1[Tamu/Pengunjung]
    E2[Admin]
    E3[Kasir / Kasir Makanan]
    E4[Petugas Check-in]
    E5[Midtrans]
    E6[Layanan Notifikasi]
    E7[Gemini AI]

    P1((1.0 Kelola Reservasi\n& Ketersediaan))
    P2((2.0 Kelola Pembayaran\n& E-Ticket))
    P3((3.0 Kelola Check-in))
    P4((4.0 Kelola POS\n& Transaksi))
    P5((5.0 Kelola Admin,\nMaster Data & Laporan))
    P6((6.0 Kelola Chatbot,\nNotifikasi & Audit))

    D1[(D1 Tamu & Reservasi/Tiket)]
    D2[(D2 Pembayaran & Bukti)]
    D3[(D3 Master & Ketersediaan)]
    D4[(D4 Transaksi POS)]
    D5[(D5 Log & Audit)]
    D6[(D6 Chatbot/Sesi)]

    E1 -->|Cek ketersediaan, pesan, cek status| P1
    P1 -->|Info unit/harga, order, status| E1
    E1 -->|Upload bukti/pilih bayar| P2
    P2 -->|Instruksi bayar, status, e-ticket| E1
    E1 -->|Pertanyaan chat| P6
    P6 -->|Jawaban/TTS| E1

    E2 -->|Login & kelola operasional| P5
    P5 -->|Dashboard, laporan, data| E2
    P5 <-->|Koordinasi verifikasi/data| P2

    E3 -->|Input transaksi| P4
    P4 -->|Ringkasan/riwayat| E3
    E4 -->|Scan QR/hash| P3
    P3 -->|Hasil validasi| E4

    P2 <-->|Snap & notifikasi status| E5
    P2 -->|Kirim pesan/e-ticket| E6
    E6 -->|Webhook/callback| P2
    P6 <-->|Prompt/respons AI| E7

    P1 <--> D1
    P1 <--> D3
    P2 <--> D1
    P2 <--> D2
    P3 <--> D1
    P4 <--> D3
    P4 <--> D4
    P5 <--> D1
    P5 <--> D2
    P5 <--> D3
    P5 <--> D4
    P5 <--> D5
    P6 <--> D5
    P6 <--> D6

    P1 -. catat aktivitas .-> P6
    P2 -. catat aktivitas .-> P6
    P3 -. catat aktivitas .-> P6
    P4 -. catat aktivitas .-> P6
    P5 -. catat aktivitas .-> P6
```

### 2.3 Level 2 — Contoh Dekomposisi Proses Kritis

#### 2.3.1 Proses 1.0 Kelola Reservasi & Ketersediaan

```mermaid
flowchart LR
    E1[Tamu]
    D1[(D1 Tamu & Reservasi)]
    D3[(D3 Master & Ketersediaan)]

    P11((1.1 Lihat Unit/Produk\n& Cek Ketersediaan))
    P12((1.2 Validasi Input\n& Hitung Harga))
    P13((1.3 Alokasi Slot\n& Simpan Reservasi))
    P14((1.4 Tampilkan Status\nPesanan))

    E1 -->|Tanggal/tipe/paket| P11
    D3 -->|Unit, produk, paket| P11
    D1 -->|Reservasi terblokir| P11
    P11 -->|Ketersediaan & harga| E1

    E1 -->|Data tamu & pilihan| P12
    D3 -->|Aturan harga/paket| P12
    P12 -->|Data valid & total| P13
    P13 <--> D1
    P13 <--> D3
    P13 -->|Order code & rincian| E1

    E1 -->|Order code| P14
    D1 -->|Data reservasi/tiket| P14
    P14 -->|Status pesanan| E1
```

#### 2.3.2 Proses 2.0 Kelola Pembayaran & E-Ticket

```mermaid
flowchart TB
    E1[Tamu]
    E2[Admin]
    E5[Midtrans]
    E6[Layanan Notifikasi]
    D1[(D1 Tamu & Reservasi)]
    D2[(D2 Pembayaran)]

    P21((2.1 Tampilkan Info\nPembayaran))
    P22((2.2 Unggah Bukti\nTransfer Manual))
    P23((2.3 Proses Pembayaran\nGateway))
    P24((2.4 Verifikasi/\nTolak/Aksi))
    P25((2.5 Terbitkan &\nKirim E-Ticket))

    E1 -->|Order code| P21
    D1 -->|Reservasi| P21
    D2 -->|Status/tagihan| P21
    P21 -->|Rincian bayar| E1

    E1 -->|Bukti transfer| P22
    P22 --> D2
    P22 --> D1

    E1 -->|Pilih gateway| P23
    P23 <--> E5
    P23 --> D2
    P23 --> D1

    E2 -->|Setujui/Tolak| P24
    E6 -->|Callback aksi| P24
    P24 --> D2
    P24 --> D1

    P24 -->|Lunas/terverifikasi| P25
    D1 -->|Data tiket/reservasi| P25
    P25 -->|E-ticket/QR| E1
    P25 -->|Kirim notifikasi| E6
```

#### 2.3.3 Proses 3.0 Kelola Check-in

```mermaid
flowchart LR
    E4[Petugas Check-in]
    D1[(D1 Tamu & Reservasi/Tiket)]

    P31((3.1 Terima & Validasi\nQR/Hash Tiket))
    P32((3.2 Perbarui Status\nCheck-in))
    P33((3.3 Tampilkan Hasil\n& Riwayat))

    E4 -->|Hash/QR| P31
    D1 -->|Data tiket & reservasi| P31
    P31 -->|Hasil validasi| P32
    P32 <--> D1
    P32 -->|Status terkini| P33
    D1 -->|Riwayat/detail| P33
    P33 -->|Hasil & riwayat| E4
```

---

## 3. Catatan

- Diagram konteks (Level 0) dan dekomposisi Level 1/2 pada dokumen ini konsisten dengan aktor, rute, dan modul utama SIRESTEDUH (reservasi, pembayaran manual/Midtrans, e-ticket, check-in, POS, admin/laporan, chatbot/notifikasi/audit).
- Untuk alur proses operasional end-to-end (flowchart langkah), lihat [FLOWCHART.md](FLOWCHART.md). Untuk aliran data rinci per data store, lihat [DFD.md](DFD.md). Untuk struktur data, lihat [ERD.md](ERD.md) dan [KAMUS_DATA.md](KAMUS_DATA.md).
