#!/usr/bin/env bash
# Installation uniquement sur une base inexistante.
set -euo pipefail
source "$(dirname "$0")/config.sh"
db=$(cd "$(dirname "$0")/../db" && pwd)
sql=(mysql --protocol=socket --default-character-set=utf8mb4)
for fichier in creer_base_escape_game insert_items insert_employes; do
    test -s "$db/$fichier.sql" || { echo "Script absent : $fichier.sql" >&2; exit 1; }
done
existe=$("${sql[@]}" -Nse "SELECT COUNT(*) FROM information_schema.schemata WHERE schema_name='escape_game'")
if [[ $existe != 0 ]]; then
    echo "escape_game existe déjà. Aucun import effectué." >&2
    exit 1
fi
for fichier in creer_base_escape_game insert_items insert_employes; do
    echo "Exécution de $fichier.sql"
    "${sql[@]}" < "$db/$fichier.sql"
done
"${sql[@]}" escape_game -e "SELECT (SELECT COUNT(*) FROM Employe) AS employes,
    (SELECT COUNT(*) FROM Enigmes) AS enigmes, (SELECT COUNT(*) FROM Accessoires) AS accessoires;"
