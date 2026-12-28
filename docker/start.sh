#!/bin/sh
set -e

cd /var/www/html

export APP_URL="${APP_URL:-${RENDER_EXTERNAL_URL:-http://localhost}}"

PORT="${PORT:-10000}"

sed -ri "s/^Listen [0-9]+$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

php artisan config:clear --ansi
php artisan package:discover --ansi
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
php artisan config:cache
php artisan view:cache

exec apache2-foreground
