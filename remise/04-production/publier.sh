#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
source docs/scripts/linux/config.sh
test -S /var/lib/mysql/mysql.sock
for site in intranet extranet; do
    id "dm-$site"
    test -d "$RACINE/$site/public"
    test ! -e "$RACINE/$site/public/index.php"
done
mariadb --protocol=socket <<'SQL'
CREATE USER 'dm-intranet'@'localhost' IDENTIFIED VIA unix_socket, 'dm-extranet'@'localhost' IDENTIFIED VIA unix_socket;
GRANT SELECT ON escape_game.* TO 'dm-intranet'@'localhost';
GRANT UPDATE ON escape_game.Reservation TO 'dm-intranet'@'localhost';
GRANT INSERT, DELETE ON escape_game.Mallette TO 'dm-intranet'@'localhost';
GRANT UPDATE ON escape_game.Enigme TO 'dm-intranet'@'localhost';
GRANT INSERT, UPDATE ON escape_game.Accessoire TO 'dm-intranet'@'localhost';
GRANT UPDATE ON escape_game.Seance TO 'dm-intranet'@'localhost';
GRANT SELECT, INSERT, UPDATE ON escape_game.Client TO 'dm-extranet'@'localhost';
GRANT SELECT, INSERT, UPDATE ON escape_game.Equipe TO 'dm-extranet'@'localhost';
GRANT SELECT, INSERT, UPDATE (date_jeu, id_scenario, id_creneau, nb_participants, id_statut) ON escape_game.Reservation TO 'dm-extranet'@'localhost';
GRANT SELECT ON escape_game.Statut TO 'dm-extranet'@'localhost';
GRANT SELECT ON escape_game.Scenario TO 'dm-extranet'@'localhost';
GRANT SELECT ON escape_game.Creneau TO 'dm-extranet'@'localhost';
SQL
for site in intranet extranet; do
    runuser -u "dm-$site" -- mariadb --protocol=socket escape_game -e 'SELECT COUNT(*) FROM Scenario'
    dest="$RACINE/$site"
    cp -R app/{config,controllers,models,services,views} "$dest/"
    cp -R app/public/{css,js} "$dest/public/"
    if [[ $site == intranet ]]; then
        cp app/public/{accueil,preparation,responsable}.php "$dest/public/"
        echo '<a href="accueil.php">Accueil</a> | <a href="preparation.php">Préparation</a> | <a href="responsable.php">Responsable</a>' > "$dest/public/index.php"
    else
        cp app/public/reservation.php "$dest/public/"
        echo '<?php header("Location: reservation.php"); exit;' > "$dest/public/index.php"
    fi
done
restorecon -RF "$RACINE"
php-fpm -t
httpd -t
systemctl restart php-fpm
systemctl reload httpd
