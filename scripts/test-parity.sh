#!/usr/bin/env bash
#
# Suite test di MySQL (parity skema produksi) — menjebak kelas bug yang
# lolos di SQLite: ENUM/constraint (contoh nyata: status reservasi tanpa
# 'checked_out' dulu lolos test karena SQLite menyimpan enum sebagai
# varchar tanpa cek).
#
# Alur: database sementara dibuat root (mysql container), privilege table
# diberikan ke user sail (root@% tidak tersedia di image mysql), suite
# phpunit dijalankan memakai koneksi MySQL, lalu database dihancurkan.
#
# Pemakaian:
#   bash scripts/test-parity.sh            # seluruh suite
#   bash scripts/test-parity.sh --filter=SomeTest   # subset
set -euo pipefail

DB="${PARITY_DB:-simateduh_parity}"

echo ">> membuat database parity: ${DB}"
docker compose exec -T mysql sh -c "mysql -uroot -p\"\$MYSQL_ROOT_PASSWORD\" -e \"DROP DATABASE IF EXISTS ${DB}; CREATE DATABASE ${DB} CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL PRIVILEGES ON ${DB}.* TO 'sail'@'%'; FLUSH PRIVILEGES;\"" 2>/dev/null

echo ">> menjalankan test suite di MySQL..."
set +e
DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_PORT=3307 DB_DATABASE="${DB}" DB_USERNAME=sail DB_PASSWORD="$(grep -E "^DB_PASSWORD=" .env | head -1 | cut -d= -f2-)" vendor/bin/phpunit "$@"
EXIT=$?
set -e

echo ">> membersihkan database parity..."
docker compose exec -T mysql sh -c "mysql -uroot -p\"\$MYSQL_ROOT_PASSWORD\" -e \"REVOKE ALL PRIVILEGES ON ${DB}.* FROM 'sail'@'%'; DROP DATABASE IF EXISTS ${DB}; FLUSH PRIVILEGES;\"" 2>/dev/null

exit $EXIT