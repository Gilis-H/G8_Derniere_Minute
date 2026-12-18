#!/usr/bin/env bash
# AlmaLinux 9 dédié au projet, avec MariaDB depuis les dépôts AlmaLinux.
set -euo pipefail
source "$(dirname "$0")/config.sh"
dnf install -y httpd mod_ssl php-fpm php-cli php-mysqlnd mysql-server mysql \
    openssl policycoreutils policycoreutils-python-utils acl rsync
# Le site PHP et la base communiquent via le socket Unix de MySQL.
cat > /etc/my.cnf.d/zz-derniere-minute.cnf <<'EOF'
[mysqld]
skip-networking
mysqlx=0
EOF
mysqld --validate-config
systemctl enable mysqld php-fpm
systemctl restart mysqld php-fpm
mysql --protocol=socket -e "SHOW VARIABLES LIKE 'skip_networking';"
echo "Services installés. Configurer maintenant les sites HTTPS."
