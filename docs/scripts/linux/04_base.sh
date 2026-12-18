#!/usr/bin/env bash
# Installation uniquement sur une base inexistante.
set -euo pipefail
source "$(dirname "$0")/config.sh"
db=$(cd "$(dirname "$0")/../db" && pwd)
sql=(mysql --protocol=socket --default-character-set=utf8mb4)
for fichier in creer_base_escape_game insert_items insert_employes seed_reservation_options; do
    test -s "$db/$fichier.sql" || { echo "Script absent : $fichier.sql" >&2; exit 1; }
done
existe=$("${sql[@]}" -Nse "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='escape_game'")
if [[ $existe != 0 ]]; then
    echo "escape_game existe déjà. Aucun import effectué." >&2
    exit 1
fi
pools=(/etc/php-fpm.d/dm-intranet.conf /etc/php-fpm.d/dm-extranet.conf)
for pool in "${pools[@]}"; do
    [[ -f $pool ]] || { echo "Pool PHP-FPM absent : $pool" >&2; exit 1; }
done
for fichier in creer_base_escape_game insert_items insert_employes seed_reservation_options; do
    echo "Exécution de $fichier.sql"
    "${sql[@]}" < "$db/$fichier.sql"
done

db_password=$(openssl rand -hex 32)
printf "CREATE USER IF NOT EXISTS 'dm_app'@'localhost' IDENTIFIED BY '%s';\nALTER USER 'dm_app'@'localhost' IDENTIFIED BY '%s';\nREVOKE ALL PRIVILEGES, GRANT OPTION FROM 'dm_app'@'localhost';\nGRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON escape_game.* TO 'dm_app'@'localhost';\n" \
    "$db_password" "$db_password" | "${sql[@]}"

tmp=$(mktemp /etc/php-fpm.d/dm-env.XXXXXX)
trap 'rm -f -- "$tmp"' EXIT
for pool in "${pools[@]}"; do
    awk '!/^[[:space:]]*env\[DB_(USER|PASSWORD)\][[:space:]]*=/' "$pool" > "$tmp"
    cat "$tmp" > "$pool"
    printf 'env[DB_USER] = dm_app\nenv[DB_PASSWORD] = %s\n' "$db_password" >> "$pool"
    chmod 600 "$pool"
done
rm -f -- "$tmp"
trap - EXIT
unset db_password
php-fpm -t
systemctl restart php-fpm

"${sql[@]}" escape_game -e "SELECT (SELECT COUNT(*) FROM Employe) AS employes,
    (SELECT COUNT(*) FROM Enigme) AS enigmes,
    (SELECT COUNT(*) FROM Accessoire) AS accessoires,
    (SELECT COUNT(*) FROM Scenario) AS scenarios,
    (SELECT COUNT(*) FROM Creneau) AS creneaux;"
