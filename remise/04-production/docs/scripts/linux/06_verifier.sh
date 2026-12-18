#!/usr/bin/env bash
set -euo pipefail
source "$(dirname "$0")/config.sh"
httpd -t
systemctl is-active httpd php-fpm mariadb firewalld
firewall-cmd --zone=public --list-all
ss -lnt
mariadb --protocol=socket escape_game -e "SHOW TABLES; SHOW VARIABLES LIKE 'skip_networking';"
if ss -H -ltn 'sport = :3306 or sport = :33060' | grep -q .; then
    echo "Port MariaDB en écoute TCP. Vérifier la configuration." >&2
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
tail -n 5 /var/log/httpd/dm-*-access.log
journalctl -k --grep='DM_SSH|DM_REFUS' -n 10 --no-pager || true
