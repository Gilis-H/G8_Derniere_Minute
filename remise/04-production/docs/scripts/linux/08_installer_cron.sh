#!/usr/bin/env bash
# Installation à lancer une fois, depuis le dossier transféré par SCP.
set -euo pipefail
(( EUID == 0 )) || { echo "Utiliser sudo." >&2; exit 1; }
cd "$(dirname "$0")"
dnf install -y cronie tar gzip util-linux
command -v mariadb-dump >/dev/null 2>&1 || {
    echo "Client mariadb-dump introuvable. Vérifier l'installation de la base (script 02)." >&2
    exit 1
}
bash -n 07_sauvegarde.sh
install -o root -g root -m 0700 07_sauvegarde.sh /usr/local/sbin/dm-backup
restorecon /usr/local/sbin/dm-backup
# Vérifier les accès aux fichiers et à MariaDB avant de programmer la tâche.
/usr/local/sbin/dm-backup
temporaire=$(mktemp /etc/cron.d/.dm-backup.XXXXXXXX)
trap 'rm -f -- "$temporaire"' EXIT
cat > "$temporaire" <<'EOF'
SHELL=/bin/bash
CRON_TZ=UTC
0 3 * * * root /usr/local/sbin/dm-backup
EOF
chmod 0644 "$temporaire"
mv -f "$temporaire" /etc/cron.d/dm-backup
restorecon /etc/cron.d/dm-backup
systemctl enable --now crond
echo "Sauvegarde programmée chaque jour à 03 h 00 UTC."
