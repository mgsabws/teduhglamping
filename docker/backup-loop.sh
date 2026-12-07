#!/bin/sh
# Loop backup database SIRESTEDUH — dijalankan container 'backup' (compose.yaml).
# Dump tiap malam 02:00 WIB (19:00 UTC), file per tanggal (idempoten saat
# container restart), rotasi 7 hari. Kredensial via env MYSQL_PWD (compose).
#
# Restore:
#   gunzip < storage/app/backups/db-YYYY-MM-DD.sql.gz | \
#     docker compose exec -T mysql sh -c 'mysql -usail -ppassword laravel'

BACKUP_DIR=/backups
DUMP_HOST=127.0.0.1
DUMP_PORT=3307
DUMP_USER=sail
DUMP_DB=laravel
RETENTION_DAYS=7

while true; do
    if [ "$(date +%H)" = "19" ]; then
        mkdir -p "$BACKUP_DIR"
        file="$BACKUP_DIR/db-$(date +%F).sql.gz"

        if [ ! -s "$file" ]; then
            echo "$(date -u '+%F %T') dump mulai..."
            tmp="$BACKUP_DIR/.dump-tmp.sql"

            # Dump ke file sementara lalu gzip — exit code mysqldump terbaca
            # jujur (pipeline mysqldump|gzip hanya melaporkan status gzip).
            if mysqldump -h "$DUMP_HOST" -P "$DUMP_PORT" -u "$DUMP_USER" \
                --single-transaction --quick --no-tablespaces "$DUMP_DB" 2>>"$BACKUP_DIR/backup-error.log" > "$tmp"; then
                gzip -c "$tmp" > "$file" && rm -f "$tmp"
                echo "$(date -u '+%F %T') OK: $file ($(du -h "$file" | cut -f1))"
            else
                echo "$(date -u '+%F %T') GAGAL dump" >&2
                rm -f "$tmp" "$file"
            fi
        fi

        find "$BACKUP_DIR" -name 'db-*.sql.gz' -mtime +"$RETENTION_DAYS" -delete
    fi

    sleep 600
done