#!/usr/bin/env bash
set -euo pipefail
source "$(dirname "$0")/config.sh"
httpd -t
systemctl is-active httpd php-fpm mysqld firewalld
firewall-cmd --zone=public --list-all
ss -lnt
mysql --protocol=socket escape_game -e "SHOW TABLES; SHOW VARIABLES LIKE 'skip_networking';"
test -s "$RACINE/intranet/services/AccesVlan.php"
for site in intranet extranet; do
    utilisateur="dm-$site"
    runuser -u "$utilisateur" -- test -w "/var/lib/php/session/$site" || {
        echo "Session PHP inaccessible pour $site." >&2; exit 1;
    }
done
if ss -H -ltn 'sport = :3306 or sport = :33060' | grep -q .; then
    echo "Port MySQL en écoute TCP. Vérifier la configuration." >&2
    exit 1
fi
for nom in "$INTRANET" "$EXTRANET"; do
    code=$(curl --noproxy '*' --cacert "$CERTS/sites.crt" --resolve "$nom:443:127.0.0.1" \
        --max-time 10 -sS -o /dev/null -w '%{http_code}' "https://$nom/")
    echo "$nom depuis la boucle locale : HTTP $code"
    if [[ $nom == "$INTRANET" ]]; then
        [[ $code == 403 ]] || { echo "Contrôler la restriction intranet." >&2; exit 1; }
    else
        [[ $code =~ ^[23] ]] || exit 1
    fi
done
code=$(curl --noproxy '*' --cacert "$CERTS/sites.crt" --resolve "$EXTRANET:443:127.0.0.1" \
    --max-time 10 -sS -o /dev/null -w '%{http_code}' "https://$EXTRANET/reservation.php")
[[ $code == 200 ]] || { echo "Réservation extranet : HTTP $code" >&2; exit 1; }
type_css=$(curl --noproxy '*' --cacert "$CERTS/sites.crt" --resolve "$EXTRANET:443:127.0.0.1" \
    --max-time 10 -sS -o /dev/null -w '%{content_type}' "https://$EXTRANET/css/reservations.css")
[[ $type_css == text/css ]] || { echo "CSS extranet invalide : $type_css" >&2; exit 1; }
echo "Réservation extranet : HTTP $code; CSS : $type_css"
tail -n 5 /var/log/httpd/dm-*-access.log
journalctl -k --grep='DM_SSH|DM_REFUS' -n 10 --no-pager || true
