#!/usr/bin/env bash
# Activer l'authentification Kerberos sur le seul hôte intranet.
set -euo pipefail
source "$(dirname "$0")/config.sh"
source_key=${1:?Indiquer le chemin du fichier keytab reçu du serveur AD}
[[ -s $source_key ]] || { echo "Keytab introuvable" >&2; exit 1; }
[[ $DOMAINE_AD =~ ^[a-z0-9][a-z0-9.-]*[.][a-z]+$ ]] || { echo "Définir DOMAINE_AD dans config.sh" >&2; exit 1; }
realm=${DOMAINE_AD^^}
spn="HTTP/$INTRANET@$realm"
policy=/etc/httpd/dm-intranet.inc
test -f "$policy" || { echo "Exécuter 03_sites.sh avant ce script." >&2; exit 1; }
dnf install -y mod_auth_gssapi krb5-workstation bind-utils
if ! dig +short "@$DNS_AD" "_kerberos._tcp.$DOMAINE_AD" SRV | grep -q ' 88 '; then
    echo "Vérifier le DNS AD, le domaine et les enregistrements Kerberos." >&2
    exit 1
fi
klist -k "$source_key" | awk 'NF {print $NF}' | grep -Fx "$spn" >/dev/null || {
    echo "Principal attendu absent : $spn" >&2; exit 1;
}
key=/etc/httpd/conf/dm-http.keytab
install -m 0640 -o root -g apache "$source_key" "$key"
restorecon "$key"
# Le navigateur obtient le ticket auprès d'AD. Apache le valide avec la keytab.
# Un nom complet est conservé dans REMOTE_USER pour identifier le domaine.
tmp=$(mktemp /etc/httpd/dm-policy.XXXXXX)
trap 'rm -f "$tmp"' EXIT
cat > "$tmp" <<EOF
AuthType GSSAPI
AuthName "Derniere Minute"
GssapiCredStore keytab:$key
GssapiAllowedMech krb5
GssapiSSLonly On
GssapiBasicAuth Off
GssapiLocalName Off
<RequireAll>
    # Apache filtre le reseau et le SSO; AccesVlan.php applique le VLAN propre a chaque page.
    Require ip $RESEAUX_INTERNES
    Require valid-user
    Require expr "%{REMOTE_USER} =~ /@${realm//./[.]}$/"
</RequireAll>
EOF
install -m 0644 "$tmp" "$policy"
restorecon "$policy"
if ! httpd -t || ! systemctl reload httpd; then
    echo 'Require all denied' > "$policy"
    systemctl restart httpd || systemctl stop httpd
    echo "Configuration SSO refusée. Intranet fermé." >&2
    exit 1
fi
echo "SSO configuré pour $spn. Valider depuis un poste du domaine."
