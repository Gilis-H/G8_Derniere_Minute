#!/usr/bin/env bash
# Sauvegarde locale de MariaDB et des deux applications. Exécution par root.
set -euo pipefail
umask 077
export PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
export LC_ALL=C
destination=/var/backups/derniere-minute
web=/var/www/derniere-minute
conserver=7

message() {
    printf '%s %s\n' "$(date -u +%FT%TZ)" "$*"
    logger -t dm-backup -- "$*" 2>/dev/null || true
}

(( EUID == 0 )) || { echo "Utiliser sudo." >&2; exit 1; }
install -d -m 0700 -o root -g root "$destination"
cd "$destination"
exec 9>.verrou
flock -n 9 || { message "Sauvegarde déjà en cours."; exit 1; }

travail=$(mktemp -d .travail.XXXXXXXX)
terminer() {
    resultat=$?
    rm -f -- "$travail/escape_game.sql" "$travail/archive.tar.gz"
    rmdir -- "$travail"
    if (( resultat != 0 )); then message "Échec de la sauvegarde (code $resultat)."; fi
}
trap terminer EXIT
trap 'exit 1' INT TERM HUP

for site in intranet extranet; do
    [[ -d "$web/$site/public" ]] || { message "Site absent : $site"; exit 1; }
done
nom="dm-$(date -u +%Y%m%dT%H%M%SZ).tar.gz"
[[ ! -e $nom ]] || { message "Archive déjà présente : $nom"; exit 1; }
message "Début de $nom"
options=(--protocol=socket --default-character-set=utf8mb4
    --single-transaction --quick --routines --events --triggers)
if ! mariadb-dump --version 2>&1 | grep -qi mariadb; then
    options+=(--no-tablespaces --set-gtid-purged=OFF)
fi
mariadb-dump "${options[@]}" escape_game > "$travail/escape_game.sql"
test -s "$travail/escape_game.sql"
tar -czf "$travail/archive.tar.gz" -C "$PWD/$travail" escape_game.sql \
    -C "$web" intranet extranet
gzip -t "$travail/archive.tar.gz"
tar -tzf "$travail/archive.tar.gz" escape_game.sql intranet/public extranet/public >/dev/null
mv -- "$travail/archive.tar.gz" "$nom"

# La rotation ne concerne que les archives datées du projet, après validation.
shopt -s nullglob
archives=(dm-????????T??????Z.tar.gz)
valides=()
for fichier in "${archives[@]}"; do
    if [[ $fichier =~ ^dm-[0-9]{8}T[0-9]{6}Z\.tar\.gz$ && -f $fichier && ! -L $fichier ]]; then
        valides+=("$fichier")
    fi
done
for ((i=0; i<${#valides[@]}-conserver; i++)); do
    rm -- "${valides[i]}"
done
message "Sauvegarde vérifiée : $destination/$nom"
