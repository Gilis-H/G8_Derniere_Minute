#!/usr/bin/env sh
set -eu

script_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)

if command -v mariadb >/dev/null 2>&1; then
    db_client=mariadb
elif command -v mysql >/dev/null 2>&1; then
    db_client=mysql
else
    printf '%s\n' "Erreur : client MySQL/MariaDB introuvable (mysql ou mariadb)." >&2
    exit 127
fi

exec "$db_client" \
    --default-character-set=utf8mb4 \
    --user="${DB_USER:-root}" \
    --password \
    < "$script_dir/creer_base_escape_game.sql"
