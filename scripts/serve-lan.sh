#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
IP="${1:-$(hostname -I | awk '{print $1}')}"
PORT="${PORT:-8000}"
echo "Akses dari HP: http://${IP}:${PORT}"
echo "Pastikan firewall mengizinkan port ${PORT} (contoh: sudo ufw allow ${PORT})"
exec php artisan serve --host=0.0.0.0 --port="$PORT"
