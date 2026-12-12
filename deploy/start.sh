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

if [ "${DB_CONNECTION:-}" = "sqlite" ] || grep -q '^DB_CONNECTION=sqlite' .env; then
    export DB_CONNECTION=sqlite
    if [ ! -f database/database.sqlite ]; then
        touch database/database.sqlite
    fi
fi

php artisan storage:link || true
php artisan migrate --force

USER_COUNT=$(php -r 'require "vendor/autoload.php"; $a=require "bootstrap/app.php"; $a->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); echo App\Models\User::count();')
if [ "${USER_COUNT}" = "0" ]; then
    php artisan db:seed --force
fi

chown -R www-data:www-data database storage bootstrap/cache public

php artisan config:cache
php artisan route:cache
php artisan view:cache

exec apache2-foreground
