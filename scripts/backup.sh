#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
BACKUP_DIR="${BACKUP_DIR:-backups}"
KEEP_DAYS="${KEEP_DAYS:-7}"
[[ "$KEEP_DAYS" =~ ^[0-9]+$ ]] || { echo 'KEEP_DAYS must be an integer' >&2; exit 1; }
mkdir -p "$BACKUP_DIR"
stamp="$(date +%Y-%m-%d_%H%M%S)"
file="$BACKUP_DIR/demo_$stamp.sql.gz"
tmp="$file.tmp"
trap 'rm -f "$tmp"' EXIT
# The backup account only has SELECT / SHOW VIEW. No tablespaces, routines or triggers.
docker compose exec -T db sh -c 'MYSQL_PWD="$BACKUP_PASSWORD" mysqldump -ubackup --default-character-set=utf8mb4 --single-transaction --skip-lock-tables --no-tablespaces --set-gtid-purged=OFF --skip-triggers demo' | gzip > "$tmp"
gzip -t "$tmp"
mv "$tmp" "$file"
echo "OK: $file ($(du -h "$file" | cut -f1))"
find "$BACKUP_DIR" -name 'demo_*.sql.gz' -mtime "+$KEEP_DAYS" -type f -delete
