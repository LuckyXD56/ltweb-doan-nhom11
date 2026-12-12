#!/usr/bin/env bash
set -e

PORT="${PORT:-8080}"
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/*.conf

if [ ! -f .env ]; then
    cp .env.example .env
fi

if [ -z "${APP_KEY:-}" ] && ! grep -q '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

if [ "${DB_CONNECTION:-}" = "sqlite" ] || { [ -z "${DB_CONNECTION:-}" ] && grep -q '^DB_CONNECTION=sqlite' .env; }; then
    export DB_CONNECTION=sqlite
    sed -i 's|^DB_CONNECTION=.*|DB_CONNECTION=sqlite|' .env
    if [ -z "${DB_DATABASE:-}" ] || [ "${DB_DATABASE:-}" = "ltw19_tro" ]; then
        export DB_DATABASE="/var/www/html/database/database.sqlite"
    fi
    sed -i "s|^DB_DATABASE=.*|DB_DATABASE=${DB_DATABASE}|" .env
    mkdir -p "$(dirname "${DB_DATABASE}")"
    if [ ! -f "${DB_DATABASE}" ]; then
        touch "${DB_DATABASE}"
    fi
fi

php artisan storage:link || true
php artisan migrate --force

USER_COUNT=$(php -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();')
if [ "${USER_COUNT}" = "0" ]; then
    php artisan db:seed --force
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data database storage bootstrap/cache public

exec apache2-foreground
