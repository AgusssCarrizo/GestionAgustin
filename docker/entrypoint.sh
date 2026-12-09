#!/bin/sh
set -e

# Render inyecta PORT y RENDER_EXTERNAL_URL.
PORT="${PORT:-10000}"
export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"

sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan config:cache
php artisan route:cache
php artisan view:cache

# Esquema al día y estructura base solo si la base está vacía.
php artisan migrate --force
php artisan sistema:inicializar

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
