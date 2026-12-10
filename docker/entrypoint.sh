#!/usr/bin/env bash
set -euo pipefail

# Adapt Apache port dynamically for Railway / Render ($PORT)
PORT_NUM="${PORT:-80}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT_NUM}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT_NUM}>/" /etc/apache2/sites-available/000-default.conf

# Ensure upload directories exist and are writable by Apache
mkdir -p /var/www/html/uploads/products /var/www/html/uploads/categories /var/www/html/uploads/reviews
chown -R www-data:www-data /var/www/html/uploads

# Initialize MySQL schema & migrations idempotently if configured
if [ "${SKIP_DB_INIT:-0}" != "1" ]; then
  if [ -n "${DB_HOST:-}" ] || [ -n "${MYSQLHOST:-}" ] || [ -n "${MYSQL_URL:-}" ] || [ -n "${DATABASE_URL:-}" ]; then
    php /var/www/html/database/init_db.php
  else
    echo "[entrypoint] No DB_HOST/MYSQLHOST/MYSQL_URL set, skipping DB init."
  fi
fi

exec apache2-foreground
