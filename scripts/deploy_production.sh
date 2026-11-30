#!/usr/bin/env bash
set -euo pipefail

# Deploy produksi Simateduh (jalankan dari root project di server).
# Prasyarat: PHP 8.5+, Composer, Node/npm, PDO driver database, mbstring, openssl, fileinfo, dan GD (wajib untuk QR e-ticket).
# Pastikan .env production sudah diisi & APP_KEY sudah ada sebelum menjalankan.

php_bin="${PHP_BIN:-php}"
composer_bin="${COMPOSER_BIN:-composer}"
npm_bin="${NPM_BIN:-npm}"

echo "[1/8] Dependency PHP (tanpa dev, optimized autoload)"
"$composer_bin" install --no-dev --prefer-dist --optimize-autoloader --no-interaction

echo "[2/8] Build aset frontend (Vite, tanpa dev server)"
if [ -f package-lock.json ]; then
  "$npm_bin" ci --ignore-scripts
else
  "$npm_bin" install --ignore-scripts
fi
"$npm_bin" run build

echo "[3/8] Bersihkan cache konfigurasi sebelum migrasi"
"$php_bin" artisan config:clear --no-interaction

echo "[4/8] Storage link (symlink public/storage -> storage/app/public)"
set +e
"$php_bin" artisan storage:link 2>/dev/null
link_status=$?
set -e
if [ $link_status -ne 0 ]; then
  echo "  -> storage:link gagal (symlink mungkin dinonaktifkan). Aplikasi memakai fallback route /storage/{path}."
  echo "  -> Alternatif: buat folder public/storage dan salin/rsync isi storage/app/public bila perlu."
fi

echo "[5/8] Migrasi database"
"$php_bin" artisan migrate --force --no-interaction

# Seed production: JANGAN jalankan UserSeeder default (password lemah). Jalankan seeder aman secara eksplisit bila perlu.
# Contoh: "$php_bin" artisan db:seed --class=UnitSeeder --force
# Untuk instalasi awal buat admin manual: php artisan tinker (buat User role admin dengan password kuat).

echo "[6/8] Hak akses folder tulis (sesuaikan user web server, mis. www-data/nginx)"
mkdir -p storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache
# chown -R www-data:www-data storage bootstrap/cache  # jalankan sebagai root bila perlu

echo "[7/8] Optimasi cache Laravel"
"$php_bin" artisan optimize:clear
"$php_bin" artisan config:cache
"$php_bin" artisan route:cache
"$php_bin" artisan view:cache
"$php_bin" artisan event:cache || true

echo "[8/8] Health check database dan environment"
"$php_bin" artisan migrate:status --no-interaction >/dev/null
"$php_bin" artisan about --only=environment --json >/dev/null

echo "Selesai. Pastikan scheduler & queue worker berjalan (lihat docs/DEPLOYMENT_PRODUCTION.md)."
