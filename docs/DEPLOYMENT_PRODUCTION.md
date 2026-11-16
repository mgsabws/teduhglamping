# Panduan Deploy Produksi — Simateduh (Laravel)

Dokumen ini merangkum langkah menyiapkan aplikasi agar **production-ready** dan checklist yang harus diverifikasi di server.

## 1) Konfigurasi `.env` produksi (wajib)

Salin template dan isi nilai nyata:

```bash
cp .env.example .env
php artisan key:generate --force
```

Set nilai berikut (lihat `.env.example`):

| Variabel | Nilai produksi | Catatan |
|---|---|---|
| `APP_NAME` | Nama aplikasi | Bebas |
| `APP_ENV` | `production` | **Wajib** |
| `APP_DEBUG` | `false` | **Wajib** (jangan `true` di publik) |
| `APP_URL` | `https://domain-anda.com` | URL kanonik + HTTPS |
| `APP_KEY` | hasil `key:generate` | Rahasia, jangan commit |
| `LOG_LEVEL` | `warning` (disarankan) | Kurangi noise, tetap tangkap error |
| `LOG_CHANNEL` / `LOG_STACK` | `stack` / `daily` | Rotasi log harian |
| `SESSION_SECURE_COOKIE` | `true` | Jika full HTTPS (disarankan) |
| `SESSION_ENCRYPT` | `true/false` | Opsional; `true` menambah proteksi data sesi |

**Database (MySQL/MariaDB disarankan):**
- `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- Buat database & user khusus dengan hak minimal (bukan root). Pastikan timezone/koneksi sesuai kebutuhan.

**Lainnya yang sering terlupa:**
- `SANCTUM_STATEFUL_DOMAINS` = domain frontend (tanpa skema), contoh: `domain-anda.com,www.domain-anda.com`
- `MAIL_*` (jangan `log` di produksi jika kirim email nyata)
- `MIDTRANS_*` / `FONNTE_*` / `TELEGRAM_*` / `GEMINI_*` → gunakan kredensial produksi & `MIDTRANS_IS_PRODUCTION=true` bila live
- `FILESYSTEM_DISK`, `QUEUE_CONNECTION`, `CACHE_STORE` sesuai infrastruktur (database/redis)

> **Keamanan:** `.env` tidak boleh di-commit (sudah di `.gitignore`). Jangan menaruh kredensial di repo/log.

## 2) Frontend (Vite) — tanpa server dev

- Build aset: `npm ci` (atau `npm install`) lalu `npm run build` (output ke `public/build`).
- Blade layout menggunakan `@vite(['resources/css/app.css', 'resources/js/app.js'])` sehingga otomatis memakai manifest build di produksi (tidak butuh `npm run dev`).
- **Jangan** jalankan Vite dev server di produksi dan pastikan tidak ada file `public/hot` di server (file ini memaksa mode dev). `public/hot` sudah di `.gitignore`/tidak ikut deploy.
- Setelah deploy, verifikasi halaman memuat CSS/JS dari `/build/...` dan tidak ada error "Vite manifest not found".

## 3) Storage & upload (`storage:link` / symlink dinonaktifkan)

- Jalankan: `php artisan storage:link` (membuat `public/storage` → `storage/app/public`).
- **Jika hosting menonaktifkan `symlink()`:**
  - Aplikasi menyediakan fallback route `GET /storage/{path}` (`StorageFallbackController`) untuk melayani file dari disk `public` bila symlink tak ada.
  - Alternatif manual: buat direktori `public/storage` dan salin isi `storage/app/public` (perlu proses sinkronisasi saat upload baru), atau pindahkan disk publik ke path yang bisa diakses web.
- Bukti pembayaran disimpan di disk `private` (non-publik) — aksesnya lewat controller/URL bertanda tangan; **jangan** expose `storage/app/private` ke web.

## 4) Database, seeder, dan permission

**Migrasi:**
```bash
php artisan migrate --force
```

**Seeder (hati-hati di produksi):**
- `DatabaseSeeder` memanggil `UserSeeder` dengan **password default lemah** (`admin123`, dll.) — **jangan** jalankan seeder ini apa adanya di server publik.
- Aman: seed data master secara selektif jika perlu, mis. `php artisan db:seed --class=UnitSeeder --force`, `--class=ProductSeeder`, `--class=ImageSeeder` (sesuaikan kebutuhan & idempotensi `updateOrCreate`).
- Buat akun admin awal secara manual dengan password kuat (tinker/fitur admin) lalu nonaktifkan/hapus akun default.

**Hak akses folder tulis (wajib):**
```bash
mkdir -p storage bootstrap/cache
chown -R <user-web>:<group-web> storage bootstrap/cache   # contoh www-data
chmod -R ug+rwX storage bootstrap/cache
```
- Web server (PHP-FPM/Nginx/Apache) harus bisa menulis ke `storage/` dan `bootstrap/cache/`.
- Pastikan subfolder framework ada: `storage/framework/{cache,sessions,views}` & `storage/logs`.

## 5) Optimasi cache Laravel (setelah setiap deploy)

Urutan yang disarankan:
```bash
php artisan optimize:clear
php artisan config:cache
php artisan route:cache   # pastikan tidak ada route Closure; project ini sudah menggunakan controller/Route::view
php artisan view:cache
php artisan event:cache   # opsional
composer install --no-dev --optimize-autoloader
```
- Jalankan ulang cache setelah mengubah `.env`, config, route, atau view.
- **Catatan route:** route Closure tidak bisa di-cache; route web telah direfaktor ke controller/`Route::view` agar `route:cache` aman.

## 6) Proses latar (scheduler & queue)

`bootstrap/app.php` mendaftarkan jadwal (expire pending, prune log/activity/token/cache). Di produksi:
- **Scheduler:** cron tiap menit: `* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1`
- **Queue:** jika `QUEUE_CONNECTION=database/redis`, jalankan worker persisten (Supervisor/systemd): `php artisan queue:work --tries=3 --timeout=90` (sesuaikan).

## 7) Checklist keamanan & hardening

- [ ] **Document root** web server mengarah ke folder `public/` (bukan root project). Root `.htaccess` disediakan sebagai pengaman jika tidak bisa diubah, tapi konfigurasi vhost yang benar tetap prioritas.
- [ ] `.env`, `.git/`, `composer.*`, `artisan`, `phpunit.xml`, `*.log`, `storage/` **tidak** dapat diakses via URL (uji langsung: harus 403/404).
- [ ] `APP_DEBUG=false`, `APP_ENV=production`, `APP_URL` HTTPS.
- [ ] HTTPS aktif (TLS), pertimbangkan HSTS di level web server/proxy.
- [ ] `public/` tidak menyajikan file sensitif; `Options -Indexes` aktif (lihat `public/.htaccess` & root `.htaccess`).
- [ ] Cookie sesi aman: `SESSION_SECURE_COOKIE=true` di HTTPS, domain/path sesuai.
- [ ] Hapus/putar kredensial default, ganti semua secret (`APP_KEY`, DB, Midtrans, Fonnte, Telegram, Gemini, token API).
- [ ] Jalankan `php artisan about` dan cek environment = production.
- [ ] Backup terjadwal untuk database & `storage/app`.
- [ ] Update dependensi keamanan secara berkala (`composer audit`, `npm audit`).

## 8) Skrip bantu

`scripts/deploy_production.sh` mengotomatiskan urutan umum (install, build, storage:link, migrate, permission, cache). Baca & sesuaikan sebelum dipakai di server Anda.
