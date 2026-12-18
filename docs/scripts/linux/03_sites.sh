#!/usr/bin/env bash
set -euo pipefail
source "$(dirname "$0")/config.sh"
install -d -m 700 "$CERTS"
crt="$CERTS/sites.crt"
key="$CERTS/sites.key"
if [[ ! -e $crt && ! -e $key ]]; then
    # Certificat de laboratoire uniquement. Ne jamais copier la clé privée.
    (umask 077
     openssl req -x509 -newkey rsa:3072 -nodes -days 90 -keyout "$key" -out "$crt" \
        -subj "/CN=$INTRANET" -addext "subjectAltName=DNS:$INTRANET,DNS:$EXTRANET")
fi
for nom in "$INTRANET" "$EXTRANET"; do
    openssl x509 -in "$crt" -noout -checkhost "$nom" | grep -Fq 'does match' || {
        echo "Certificat incompatible avec $nom" >&2; exit 1;
    }
done
install -d -m 755 "$RACINE/refus"
for site in intranet extranet; do
    utilisateur="dm-$site"
    if ! id "$utilisateur" >/dev/null 2>&1; then
        useradd --system --user-group --no-create-home --shell /sbin/nologin "$utilisateur"
    fi
    # Les processus PHP gardent des sessions privées, mais doivent traverser le parent commun.
    install -d -o "$utilisateur" -g "$utilisateur" -m 0700 "/var/lib/php/session/$site"
    setfacl -m "u:$utilisateur:--x" /var/lib/php/session
    pool="/etc/php-fpm.d/dm-$site.conf"
    env_lignes=()
    if [[ -f $pool ]]; then
        mapfile -t env_lignes < <(sed -n '/^[[:space:]]*env\[/p' "$pool")
    fi
    cat > "$pool" <<EOF
[dm-$site]
user = $utilisateur
group = $utilisateur
listen = /run/php-fpm/dm-$site.sock
listen.owner = apache
listen.group = apache
listen.mode = 0660
pm = ondemand
pm.max_children = 5
php_admin_value[session.save_path] = /var/lib/php/session/$site
php_admin_flag[display_errors] = off
php_admin_flag[log_errors] = on
EOF
    if ((${#env_lignes[@]})); then
        printf '%s\n' "${env_lignes[@]}" >> "$pool"
    fi
    chmod 600 "$pool"
    unset env_lignes
    public="$RACINE/$site/public"
    install -d -m 755 "$public"
    if [[ ! -e $public/index.php && ! -e $public/index.html ]]; then
        printf '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Dernière Minute</title><h1>Dernière Minute · %s</h1></html>\n' "$site" > "$public/index.html"
    fi
done
# Sur AlmaLinux, mod_ssl installe déjà Listen 443 et un hôte par défaut.
# Sauvegarder la configuration d'origine hors des fichiers chargés.
conf=/etc/httpd/conf.d/00-derniere-minute.conf
ssl=/etc/httpd/conf.d/ssl.conf
if [[ -f $ssl ]]; then
    [[ ! -e $ssl.dm-original ]] || { echo "Contrôler le nouveau ssl.conf avant de relancer." >&2; exit 1; }
    mv "$ssl" "$ssl.dm-original"
fi
chmod 600 "$key"
restorecon -RF "$RACINE" "$CERTS"
# Le premier hôte refuse les noms inconnus. Pas de paramètres GET dans les accès.
if [[ ! -f /etc/httpd/dm-intranet.inc ]]; then
    echo 'Require all denied' > /etc/httpd/dm-intranet.inc
fi
cat > "$conf" <<EOF
ServerName $EXTRANET
Listen 443 https
SSLProtocol -all +TLSv1.2 +TLSv1.3
LogFormat "%a %t %u %m %U %>s %B" dm
<VirtualHost *:80>
    ServerName refus.invalid
    DocumentRoot "$RACINE/refus"
    <Location "/">
        Require all denied
    </Location>
</VirtualHost>
EOF
for site in refus intranet extranet; do
    politique=""
    gestion_php=""
    if [[ $site != refus ]]; then
        gestion_php="SetHandler \"proxy:unix:/run/php-fpm/dm-$site.sock|fcgi://localhost\""
    fi
    case "$site" in
        refus) nom=refus.invalid; dossier="$RACINE/refus"; acces="all denied" ;;
        intranet) nom=$INTRANET; dossier="$RACINE/intranet/public"; acces="all denied"
            # La règle reste fermée tant que le fichier SSO n'existe pas.
            politique="Include /etc/httpd/dm-intranet.inc" ;;
        extranet) nom=$EXTRANET; dossier="$RACINE/extranet/public"; acces="all granted" ;;
    esac
    cat >> "$conf" <<EOF
<VirtualHost *:443>
    ServerName $nom
    DocumentRoot "$dossier"
    SSLEngine on
    SSLCertificateFile "$crt"
    SSLCertificateKeyFile "$key"
    <Directory "$dossier">
        Options None
        AllowOverride None
        DirectoryIndex index.php index.html
        Require $acces
    </Directory>
    <Location "/">
        ${politique:-Require $acces}
    </Location>
    <LocationMatch "/[.]">
        Require all denied
    </LocationMatch>
    <FilesMatch "[.](php|phar)$">
        $gestion_php
    </FilesMatch>
    ErrorLog /var/log/httpd/dm-${site}-error.log
    CustomLog /var/log/httpd/dm-${site}-access.log dm
</VirtualHost>
EOF
done
restorecon "$conf"
restorecon -RF /var/lib/php/session /etc/php-fpm.d
php-fpm -t
httpd -t
systemctl restart php-fpm
systemctl enable httpd
systemctl restart httpd
httpd -S
openssl x509 -in "$crt" -noout -fingerprint -sha256 -enddate
echo "Les env[] existants des pools sont conservés sans afficher leurs valeurs."
echo "Le script 04 configure DB_USER et DB_PASSWORD sans afficher le secret."
