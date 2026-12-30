#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
BACKUP_DIR="${BACKUP_DIR:-backups}"
if [[ $# -gt 0 ]]; then file="$1"; else
  shopt -s nullglob
  files=("$BACKUP_DIR"/demo_*.sql.gz)
  (("${#files[@]}">0)) || { echo 'Спочатку створіть резервну копію.' >&2; exit 1; }
  file="${files[-1]}"
fi
verify_db="demo_verify_$(date +%s)_$$"
rootsql() { docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot --default-character-set=utf8mb4 "$@"' sh "$@"; }
gzip -t "$file"
# Only create and drop a unique verification database; never alter the original demo DB.
rootsql -e "CREATE DATABASE \`$verify_db\` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci"
cleanup() { rootsql -e "DROP DATABASE IF EXISTS \`$verify_db\`" >/dev/null 2>&1 || true; }
trap cleanup EXIT
gzip -dc "$file" | rootsql "$verify_db"
echo "Копія: $file"
printf '%-22s %9s %9s  %s\n' TABLE ORIGINAL RESTORED RESULT
bad=0
for t in clients trainers halls membership_types memberships classes enrollments visits payments web_accounts; do
    a="$(rootsql -Nse "SELECT COUNT(*) FROM demo.\`$t\`")"
    b="$(rootsql -Nse "SELECT COUNT(*) FROM \`$verify_db\`.\`$t\`")"
    if [[ "$a" == "$b" ]]; then r=OK; else r=MISMATCH; bad=1; fi
    printf '%-22s %9s %9s  %s\n' "$t" "$a" "$b" "$r"
done
if [[ $bad -eq 0 ]]; then echo "Копія придатна до відновлення."; else echo "Розбіжність з поточною БД. Перевірте, чи дані не змінювалися після створення копії."; exit 1; fi
