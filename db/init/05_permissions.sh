#!/bin/sh
set -eu
# MySQL Docker створює app з ALL на demo; замінюємо ці права на CRUD.
# Для коректної передачі пароля backup у SQL допускаємо лише безпечний набір символів.
case "${BACKUP_PASSWORD:-}" in
  ''|*[!a-zA-Z0-9_@%+=.-]*) echo 'BACKUP_PASS: allowed characters A-Z a-z 0-9 _ @ % + = . -' >&2; exit 1 ;;
esac
MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot <<SQL
REVOKE ALL PRIVILEGES, GRANT OPTION FROM 'app'@'%';
GRANT SELECT, INSERT, UPDATE, DELETE ON demo.* TO 'app'@'%';
CREATE USER 'backup'@'localhost' IDENTIFIED BY '${BACKUP_PASSWORD}';
GRANT SELECT, SHOW VIEW ON demo.* TO 'backup'@'localhost';
SQL
