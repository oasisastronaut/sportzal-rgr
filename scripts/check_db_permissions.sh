#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
appsql() { docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u"$MYSQL_USER" --default-character-set=utf8mb4 demo "$@"' sh "$@"; }
rootsql() { docker compose exec -T db sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot --default-character-set=utf8mb4 demo "$@"' sh "$@"; }
appsql -e 'SELECT CURRENT_USER(); SHOW GRANTS; SELECT COUNT(*) AS clients FROM clients;'
# Isolated probe table; even if improperly privileged, the attempt cannot delete business data.
probe="rgr_perm_probe_$(date +%s)_$$"
rootsql -e "CREATE TABLE \`$probe\` (id INT PRIMARY KEY)"
cleanup() { rootsql -e "DROP TABLE IF EXISTS \`$probe\`" >/dev/null 2>&1 || true; }
trap cleanup EXIT
if result="$(appsql -e "DROP TABLE \`$probe\`" 2>&1)"; then
    echo 'FAIL: application has DROP privilege'; exit 1
fi
printf '%s\n' "$result"
if grep -q 'ERROR 1142' <<<"$result"; then echo 'OK: DROP заборонено (1142)'; else echo 'FAIL: unexpected database error'; exit 1; fi
