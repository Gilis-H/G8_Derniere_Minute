#!/usr/bin/env bash
# AlmaLinux 9 dédié au projet, avec la version MariaDB des dépôts AlmaLinux.
set -euo pipefail
source "$(dirname "$0")/config.sh"
dnf install -y httpd mod_ssl php-fpm php-cli php-mysqlnd mariadb-server mariadb php-mbstring \
    openssl policycoreutils policycoreutils-python-utils
# Le site PHP et la base communiquent via le socket Unix de MariaDB.
cat > /etc/my.cnf.d/zz-derniere-minute.cnf <<'EOF'
[mariadb]
skip-networking
EOF
php -r 'exit(PHP_VERSION_ID >= 80200 ? 0 : 1);' || { echo "PHP 8.2 minimum requis"; exit 1; }
systemctl enable mariadb php-fpm
systemctl restart mariadb php-fpm
mariadb --protocol=socket -e "SHOW VARIABLES LIKE 'skip_networking';"
echo "Services installés. Configurer maintenant les sites HTTPS."
