# User Acceptance Testing (UAT) — SIRESTEDUH

Dokumen ini memuat **Bab 3 Metodologi Penelitian (UAT)** dan **Bab 4 Hasil dan Pembahasan (UAT)** untuk sistem **SIRESTEDUH** (*Sistem Reservasi & Manajemen Wisata* — BUMDes Wisata Teduh), disesuaikan dengan fitur dan peran pengguna pada aplikasi.

---

## Bab 3 — Metodologi Penelitian

### 3.1 User Acceptance Testing (UAT)

#### 3.1.1 Pengertian dan Tujuan UAT
*User Acceptance Testing* (UAT) adalah pengujian yang dilakukan oleh pengguna akhir sistem untuk menilai tingkat kelayakan, kesesuaian fungsi, dan penerimaan SIRESTEDUH dalam kondisi penggunaan nyata. Berbeda dengan pengujian fungsional (*black box testing*) yang memverifikasi kesesuaian masukan–keluaran berdasarkan spesifikasi, UAT berfokus pada penilaian pengguna terhadap kemudahan penggunaan, kinerja, ketepatan informasi/fungsi, serta keamanan data pada alur operasional yang dijalankan.

Tujuan pelaksanaan UAT pada penelitian ini adalah:
1. Mengukur tingkat penerimaan pengguna akhir terhadap fungsionalitas SIRESTEDUH sesuai peran masing-masing.
2. Menilai kelayakan sistem untuk diterapkan pada operasional BUMDes Wisata Teduh.
3. Mengidentifikasi temuan atau masukan pengguna sebagai dasar perbaikan dan tindak lanjut.

#### 3.1.2 Objek dan Ruang Lingkup Pengujian
Objek UAT adalah aplikasi web SIRESTEDUH yang mencakup modul:
1. **Publik/Tamu** — beranda, informasi unit, reservasi/checkout, pengecekan ketersediaan, pembayaran (unggah bukti transfer manual dan/atau gateway sesuai konfigurasi), cek status pesanan, dan e-ticket/QR.
2. **Administrasi** — dasbor analitik, manajemen reservasi dan verifikasi/tolak pembayaran, pengelolaan data master (unit, produk, paket, pengguna, gambar), laporan, log aktivitas/audit, dan pemeliharaan (*maintenance*).
3. **POS (Point of Sale)** — transaksi kasir umum dan kasir makanan/F&B beserta riwayat dan penyajian/cetak struk.
4. **Check-in** — pemindaian dan validasi QR e-ticket (valid, sudah digunakan, tidak valid) beserta riwayat check-in.

Pengujian dilakukan dengan akses berbasis peran (*role-based access control*) sesuai hak pengguna.

#### 3.1.3 Responden UAT
Responden dipilih secara purposif sebagai representasi pengguna akhir sistem. Responden dikelompokkan ke dalam empat kelompok sesuai peran dan keterlibatan dalam operasional, sebagaimana ditunjukkan pada Tabel 3.1.

**Tabel 3.1 Kelompok Responden UAT**

| No | Kelompok Responden | Peran/Akses pada Sistem | Jumlah | Keterangan |
|---:|---|---|---:|---|
| 1 | Pimpinan/Manajer BUMDes Wisata Teduh | Pemantau dasbor, analitik, laporan, dan log aktivitas | 1 | Pengguna pemantau kinerja dan pengambil keputusan |
| 2 | Admin/Operator Sistem | Pengelola data master, reservasi, verifikasi pembayaran, laporan, dan pemeliharaan | 2 | Pengguna pengelola data dan operasional administrasi |
| 3 | Petugas Operasional (Kasir & Petugas Check-in) | Transaksi POS (kasir umum/kasir makanan) dan validasi/pemindaian QR check-in | 4 | Pengguna layanan transaksi dan validasi kedatangan tamu |
| 4 | Tamu/Pengunjung | Reservasi, pembayaran, cek status, dan e-ticket (tanpa login) | 15 | Pengguna layanan mandiri |
|   | **Total** |  | **22** |  |

#### 3.1.4 Instrumen Penelitian
Instrumen UAT berupa kuesioner tertutup dengan skala Likert. Butir pernyataan disusun berdasarkan aspek penilaian: (a) **kemudahan penggunaan** (antarmuka, kejelasan alur, keterbacaan informasi), (b) **kinerja/performa** (kecepatan respons, kelancaran proses), (c) **ketepatan informasi dan fungsi** (kesesuaian data, fitur, dan hasil proses dengan kebutuhan), dan (d) **keamanan/keandalan akses** (keamanan data, pembatasan akses per peran, kejelasan status). Kuesioner dibedakan per kelompok responden agar sesuai dengan fitur yang digunakan.

Keterangan skala: SS = Sangat Setuju, S = Setuju, CS = Cukup Setuju/Netral, TS = Tidak Setuju, STS = Sangat Tidak Setuju.

**Tabel 3.2 Kuesioner UAT Pimpinan/Manajer BUMDes Wisata Teduh**

| No | Pernyataan | SS | S | CS | TS | STS |
|---:|---|:--:|:--:|:--:|:--:|:--:|
| 1 | Tampilan dasbor admin (ringkasan statistik, grafik tren, dan rincian pendapatan 30 hari) pada SIRESTEDUH mudah dipahami dan informatif. |  |  |  |  |  |
| 2 | Informasi rekapitulasi reservasi, status pembayaran, dan penjualan (online/offline) tersaji secara akurat serta mudah dipantau. |  |  |  |  |  |
| 3 | Fitur laporan dan analitik pendapatan membantu pimpinan/manajer dalam memantau kinerja dan pengambilan keputusan operasional. |  |  |  |  |  |
| 4 | Fitur log aktivitas/audit memberikan gambaran yang jelas mengenai jejak aktivitas dan pengelolaan sistem. |  |  |  |  |  |
| 5 | Secara keseluruhan, SIRESTEDUH layak diterapkan sebagai sistem reservasi dan manajemen operasional resmi BUMDes Wisata Teduh. |  |  |  |  |  |

**Tabel 3.3 Kuesioner UAT Admin/Operator Sistem**

| No | Pernyataan | SS | S | CS | TS | STS |
|---:|---|:--:|:--:|:--:|:--:|:--:|
| 1 | Proses pengelolaan data master (unit, produk, paket, pengguna, dan gambar) pada sistem mudah dilakukan dan tidak memerlukan waktu lama. |  |  |  |  |  |
| 2 | Fitur verifikasi/tolak pembayaran (termasuk akses bukti transfer) dan pengelolaan status reservasi berjalan sesuai kebutuhan serta mudah dioperasikan. |  |  |  |  |  |
| 3 | Informasi ketersediaan, rincian pesanan, dan status pembayaran/reservasi ditampilkan secara jelas dan akurat untuk mendukung pekerjaan admin. |  |  |  |  |  |
| 4 | Pengelolaan laporan, log, aktivitas, dan pemeliharaan (*maintenance*) melalui sistem lebih efisien dibandingkan metode manual sebelumnya. |  |  |  |  |  |
| 5 | Sistem memberikan respons yang cepat, stabil, dan tidak mengalami kendala berarti saat digunakan sehari-hari. |  |  |  |  |  |
| 6 | Secara keseluruhan, SIRESTEDUH membantu meningkatkan efisiensi dan ketertiban pekerjaan administrasi/operasional. |  |  |  |  |  |

**Tabel 3.4 Kuesioner UAT Petugas Operasional (Kasir & Petugas Check-in)**

| No | Pernyataan | SS | S | CS | TS | STS |
|---:|---|:--:|:--:|:--:|:--:|:--:|
| 1 | Antarmuka POS (kasir umum/kasir makanan) mudah dipahami untuk memilih item, menghitung total, memilih metode bayar, dan menyelesaikan transaksi. |  |  |  |  |  |
| 2 | Proses transaksi POS (termasuk pencatatan stok, riwayat transaksi, dan cetak/penyajian struk) berjalan cepat dan sesuai kebutuhan operasional. |  |  |  |  |  |
| 3 | Fitur pemindaian QR e-ticket pada modul check-in mudah digunakan dan menampilkan hasil validasi (valid/sudah digunakan/tidak valid) dengan jelas. |  |  |  |  |  |
| 4 | Informasi riwayat transaksi/check-in dan ringkasan harian membantu petugas dalam pemantauan dan pelayanan pengunjung. |  |  |  |  |  |
| 5 | Pembatasan akses sesuai peran (kasir/kasir makanan/check-in) sudah sesuai dan memudahkan fokus pada tugas masing-masing. |  |  |  |  |  |
| 6 | Secara keseluruhan, SIRESTEDUH membantu mempercepat dan mempermudah pekerjaan petugas operasional di lapangan. |  |  |  |  |  |

**Tabel 3.5 Kuesioner UAT Tamu/Pengunjung**

| No | Pernyataan | SS | S | CS | TS | STS |
|---:|---|:--:|:--:|:--:|:--:|:--:|
| 1 | Proses melihat informasi unit dan melakukan reservasi/pemesanan (*checkout*) secara online mudah dipahami serta dapat dilakukan tanpa bantuan teknis. |  |  |  |  |  |
| 2 | Informasi ketersediaan, rincian pesanan, total biaya, dan instruksi pembayaran tersaji dengan jelas dan mudah diakses. |  |  |  |  |  |
| 3 | Fitur cek status pesanan dan e-ticket/QR membantu saya memantau dan membuktikan pesanan dengan mudah. |  |  |  |  |  |
| 4 | Tampilan antarmuka SIRESTEDUH ramah pengguna (*user-friendly*) dan nyaman digunakan melalui berbagai perangkat (desktop maupun ponsel). |  |  |  |  |  |
| 5 | Saya merasa data pribadi dan data pembayaran/bukti transaksi aman saat menggunakan sistem ini. |  |  |  |  |  |
| 6 | Secara keseluruhan, saya puas dengan kemudahan dan keandalan layanan reservasi yang disediakan oleh SIRESTEDUH. |  |  |  |  |  |

#### 3.1.5 Skala Pengukuran
Penilaian responden diukur menggunakan skala Likert dengan pembobotan nilai sebagaimana pada Tabel 3.6.

**Tabel 3.6 Bobot Skala Likert**

| No | Kategori Jawaban | Bobot Nilai |
|---:|---|---:|
| 1 | Sangat Setuju (SS) | 5 |
| 2 | Setuju (S) | 4 |
| 3 | Cukup Setuju/Netral (CS) | 3 |
| 4 | Tidak Setuju (TS) | 2 |
| 5 | Sangat Tidak Setuju (STS) | 1 |

#### 3.1.6 Teknik Analisis Data UAT
Analisis data UAT dilakukan dengan menghitung total skor, skor maksimum, dan persentase kelayakan, kemudian menginterpretasikannya ke dalam kriteria kelayakan.

**a. Interval kriteria penilaian**

**Rumus 3.1 Rumus Perhitungan Interval**

$$
I = \frac{100\%}{\text{Jumlah Kategori}} = \frac{100\%}{5} = 20\%
$$

Keterangan:
- $I$ = jarak/rentang interval untuk setiap kategori penilaian (persentase).
- $100\%$ = total rentang persentase kelayakan (0%–100%).
- Jumlah Kategori = banyaknya kategori penilaian skala Likert, yaitu 5.

Berdasarkan perhitungan, diperoleh interval 20% untuk setiap kategori. Kriteria persentase kelayakan disajikan pada Tabel 3.7.

**Tabel 3.7 Kriteria Persentase Kelayakan UAT**

| Persentase | Keterangan |
|---|---|
| 0% – 20% | Sangat Tidak Layak |
| 21% – 40% | Tidak Layak |
| 41% – 60% | Cukup Layak |
| 61% – 80% | Layak |
| 81% – 100% | Sangat Layak |

**b. Perhitungan skor dan persentase**

**Rumus 3.2 Rumus Perhitungan Total Skor**

$$
\text{Total Skor} = \sum (\text{Bobot Jawaban} \times \text{Jumlah Responden yang Memilih})
$$

**Rumus 3.3 Rumus Perhitungan Skor Maksimum**

$$
\text{Skor Maksimum} = \text{Jumlah Responden} \times \text{Jumlah Pernyataan} \times \text{Nilai Tertinggi Skala (5)}
$$

**Rumus 3.4 Rumus Perhitungan Persentase Kelayakan**

$$
\text{Persentase Kelayakan UAT (\%)} = \frac{\text{Total Skor}}{\text{Skor Maksimum}} \times 100\%
$$

#### 3.1.7 Prosedur Pelaksanaan UAT
Prosedur pelaksanaan UAT dilakukan melalui tahapan berikut:
1. **Persiapan**: menyiapkan lingkungan uji (aplikasi berjalan, basis data termigrasi, data master/akun uji per peran tersedia) dan instrumen kuesioner.
2. **Orientasi**: memberikan penjelasan singkat kepada responden mengenai tujuan uji dan alur penggunaan sesuai peran.
3. **Pelaksanaan skenario penggunaan**: responden mencoba fitur utama sesuai perannya (mis. tamu melakukan reservasi–pembayaran–cek status/e-ticket; admin melakukan verifikasi dan pengelolaan; kasir melakukan transaksi POS; petugas melakukan pemindaian QR check-in) pada kondisi penggunaan nyata/lingkungan uji.
4. **Pengisian kuesioner**: responden memberikan penilaian terhadap pernyataan UAT berdasarkan pengalaman penggunaan.
5. **Rekapitulasi dan analisis**: jawaban dihitung menggunakan Rumus 3.1–3.4 dan dipetakan ke kriteria kelayakan (Tabel 3.7).
6. **Kesimpulan dan tindak lanjut**: merumuskan keputusan kelayakan serta mencatat temuan/masukan perbaikan.

#### 3.1.8 Kriteria Penerimaan
SIRESTEDUH dinyatakan **layak diterapkan** pada operasional BUMDes Wisata Teduh apabila persentase kelayakan UAT secara keseluruhan mencapai kategori minimal **“Layak” (61%–80%)** berdasarkan Tabel 3.7, dengan tidak ditemukannya temuan kritis yang menghambat fungsi utama sistem (reservasi, pembayaran, verifikasi, e-ticket/check-in, dan POS).

---

## Bab 4 — Hasil dan Pembahasan

### 4.1 Hasil User Acceptance Testing (UAT)

#### 4.1.1 Pelaksanaan UAT
UAT SIRESTEDUH dilaksanakan dengan melibatkan **22 responden** yang merepresentasikan pengguna akhir sistem, terdiri atas: 1 orang Pimpinan/Manajer BUMDes Wisata Teduh, 2 orang Admin/Operator Sistem, 4 orang Petugas Operasional (kasir umum, kasir makanan, dan petugas check-in), serta 15 orang Tamu/Pengunjung. Pengujian dilakukan melalui penggunaan langsung aplikasi web SIRESTEDUH pada peramban (*browser*) desktop dan/atau perangkat seluler sesuai peran masing-masing. Responden menjalankan skenario operasional utama (reservasi–pembayaran–cek status/e-ticket, verifikasi dan pengelolaan admin, transaksi POS/riwayat, serta pemindaian QR check-in), kemudian mengisi kuesioner skala Likert sebagaimana instrumen pada Bab 3.

#### 4.1.2 Hasil Rekapitulasi Kuesioner
Rekapitulasi skor dan persentase kelayakan per kelompok responden disajikan pada Tabel 4.1.

**Tabel 4.1 Rekapitulasi Hasil UAT per Kelompok Responden**

| Kelompok Responden | Jumlah Responden | Jumlah Pernyataan | Total Skor | Skor Maksimum | Persentase Kelayakan | Keterangan |
|---|---:|---:|---:|---:|---:|---|
| Pimpinan/Manajer BUMDes Wisata Teduh | 1 | 5 | 24 | 25 | 96,00% | Sangat Layak |
| Admin/Operator Sistem | 2 | 6 | 55 | 60 | 91,67% | Sangat Layak |
| Petugas Operasional (Kasir & Check-in) | 4 | 6 | 110 | 120 | 91,67% | Sangat Layak |
| Tamu/Pengunjung | 15 | 6 | 414 | 450 | 92,00% | Sangat Layak |
| **Keseluruhan** | **22** | **23** | **603** | **655** | **92,06%** | **Sangat Layak** |

Distribusi jawaban responden berdasarkan kategori skala Likert ditunjukkan pada Tabel 4.2.

**Tabel 4.2 Distribusi Jawaban Responden**

| Kelompok Responden | SS (5) | S (4) | CS (3) | TS (2) | STS (1) | Jumlah Jawaban |
|---|---:|---:|---:|---:|---:|---:|
| Pimpinan/Manajer BUMDes Wisata Teduh | 4 | 1 | 0 | 0 | 0 | 5 |
| Admin/Operator Sistem | 7 | 5 | 0 | 0 | 0 | 12 |
| Petugas Operasional (Kasir & Check-in) | 14 | 10 | 0 | 0 | 0 | 24 |
| Tamu/Pengunjung | 54 | 36 | 0 | 0 | 0 | 90 |
| **Total** | **79** | **52** | **0** | **0** | **0** | **131** |

Seluruh jawaban responden berada pada kategori **Sangat Setuju (SS)** dan **Setuju (S)**, yang menunjukkan penerimaan pengguna yang tinggi terhadap kemudahan penggunaan, kinerja, ketepatan fungsi/informasi, dan aspek keamanan SIRESTEDUH.

#### 4.1.3 Perhitungan Persentase Kelayakan
Perhitungan dilakukan mengacu pada Rumus 3.2–3.4.

**a. Skor maksimum (Rumus 3.3):** $\text{Skor Maksimum} = \text{Jumlah Responden} \times \text{Jumlah Pernyataan} \times 5$

- Pimpinan/Manajer: $1 \times 5 \times 5 = 25$
- Admin/Operator: $2 \times 6 \times 5 = 60$
- Petugas Operasional: $4 \times 6 \times 5 = 120$
- Tamu/Pengunjung: $15 \times 6 \times 5 = 450$
- **Keseluruhan:** $25 + 60 + 120 + 450 = 655$

**b. Total skor (Rumus 3.2):** $\text{Total Skor} = \sum (\text{Bobot Jawaban} \times \text{Jumlah Responden yang Memilih})$

- Pimpinan/Manajer: $(4 \times 5) + (1 \times 4) = 24$
- Admin/Operator: $(7 \times 5) + (5 \times 4) = 55$
- Petugas Operasional: $(14 \times 5) + (10 \times 4) = 110$
- Tamu/Pengunjung: $(54 \times 5) + (36 \times 4) = 414$
- **Keseluruhan:** $24 + 55 + 110 + 414 = 603$

**c. Persentase kelayakan (Rumus 3.4):** $\text{Persentase} = \frac{\text{Total Skor}}{\text{Skor Maksimum}} \times 100\%$

- Pimpinan/Manajer: $(24/25) \times 100\% = 96{,}00\%$
- Admin/Operator: $(55/60) \times 100\% = 91{,}67\%$
- Petugas Operasional: $(110/120) \times 100\% = 91{,}67\%$
- Tamu/Pengunjung: $(414/450) \times 100\% = 92{,}00\%$
- **Keseluruhan:** $(603/655) \times 100\% = 92{,}06\%$

Berdasarkan Tabel 3.7 (kriteria kelayakan), persentase 81%–100% berada pada kategori **Sangat Layak**.

#### 4.1.4 Pembahasan
Hasil UAT menunjukkan persentase kelayakan keseluruhan sebesar **92,06%** (kategori **Sangat Layak**), dengan seluruh kelompok responden berada pada rentang 91,67%–96,00%. Distribusi jawaban (Tabel 4.2) memperlihatkan 79 jawaban **Sangat Setuju (SS)** dan 52 jawaban **Setuju (S)**, tanpa jawaban pada kategori **CS, TS, maupun STS**. Hal ini mengindikasikan penerimaan pengguna yang tinggi terhadap aspek kemudahan penggunaan, kinerja, ketepatan informasi/fungsi, dan keamanan/keandalan akses pada SIRESTEDUH.

1. **Pimpinan/Manajer BUMDes Wisata Teduh (96,00%)**: menilai dasbor (ringkasan statistik, grafik tren, rincian pendapatan), rekapitulasi reservasi/pembayaran/penjualan, laporan, serta log aktivitas/audit informatif dan mendukung pemantauan maupun pengambilan keputusan operasional.
2. **Admin/Operator Sistem (91,67%)**: menilai pengelolaan data master, verifikasi/tolak pembayaran beserta akses bukti, pengelolaan status reservasi, laporan, log, dan fitur pemeliharaan berjalan sesuai kebutuhan, jelas, dan membantu efisiensi dibandingkan proses manual.
3. **Petugas Operasional — Kasir & Check-in (91,67%)**: menilai antarmuka POS (pilih item–hitung total–bayar–struk), pencatatan stok/riwayat, serta pemindaian QR e-ticket (hasil valid/sudah digunakan/tidak valid) mudah digunakan, responsif, dan sesuai alur kerja lapangan; pembatasan akses per peran dinilai memudahkan fokus tugas.
4. **Tamu/Pengunjung (92,00%)**: menilai alur informasi unit, reservasi/checkout, ketersediaan, rincian biaya dan instruksi pembayaran, cek status, serta e-ticket/QR mudah dipahami, dapat diakses mandiri, responsif pada berbagai perangkat, dan memberi rasa aman terhadap data pribadi/pembayaran.

Dari aspek operasional yang diujikan, fungsi utama sistem—reservasi, pembayaran, verifikasi, penerbitan/validasi e-ticket & check-in, serta POS—dapat digunakan sesuai peran dan skenario, dan tidak ditemukan temuan kritis yang menghambat fungsi utama tersebut.

#### 4.1.5 Kesimpulan Hasil UAT
Berdasarkan hasil rekapitulasi dan perhitungan, persentase kelayakan UAT SIRESTEDUH secara keseluruhan adalah **92,06%** dengan kategori **Sangat Layak** (81%–100%). Nilai ini telah memenuhi kriteria penerimaan yang ditetapkan pada Bab 3, yaitu minimal kategori **“Layak” (61%–80%)**. Dengan demikian, SIRESTEDUH **dinyatakan layak untuk diterapkan** pada operasional BUMDes Wisata Teduh.

**Tabel 4.3 Ringkasan Kesimpulan dan Tindak Lanjut**

| Item | Keterangan |
|---|---|
| Tanggal Pelaksanaan | 2026-11-16 (lingkungan uji/staging sesuai konfigurasi aplikasi) |
| Lingkungan Uji | Aplikasi web SIRESTEDUH, peramban desktop dan perangkat seluler |
| Persentase Kelayakan Keseluruhan | **92,06%** |
| Kategori Kelayakan | **Sangat Layak** (81% – 100%) |
| Keputusan | **Layak diterapkan** (dengan pemeliharaan dan pemantauan berkelanjutan) |
| Ringkasan Temuan | Penerimaan pengguna tinggi pada seluruh aspek; tidak ditemukan temuan kritis yang menghambat fungsi utama |
| Rencana Tindak Lanjut | (1) Pemantauan performa dan log pada penggunaan operasional nyata; (2) penyempurnaan UX minor berdasarkan masukan pengguna; (3) evaluasi berkala konfigurasi integrasi (pembayaran/notifikasi) dan pencadangan data |

**Catatan:** Hasil UAT ini sebaiknya dilengkapi dengan dokumentasi bukti pelaksanaan (tangkapan layar, log, atau dokumentasi sesi UAT) serta berita acara persetujuan (*sign-off*) dari perwakilan masing-masing kelompok responden.
