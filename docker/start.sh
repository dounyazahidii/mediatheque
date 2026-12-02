#!/bin/sh
set -eu

mkdir -p var/cache var/log
if [ -z "${APP_SECRET:-}" ]; then
    if [ ! -s var/.app-secret ]; then
        (umask 077; php -r 'echo bin2hex(random_bytes(32));' > var/.app-secret)
    fi
    APP_SECRET=$(cat var/.app-secret)
    export APP_SECRET
fi

if [ -n "${DATABASE_PASSWORD_FILE:-}" ]; then
    database_password=$(cat "$DATABASE_PASSWORD_FILE")
    DATABASE_URL="mysql://mediatheque_app:$database_password@database:3306/mediatheque?charset=utf8mb4"
    export DATABASE_URL
fi

if [ -z "${DEMO_PASSWORD:-}" ]; then
    if [ ! -s var/.demo-password ]; then
        (umask 077; php -r 'echo bin2hex(random_bytes(12));' > var/.demo-password)
    fi
    DEMO_PASSWORD=$(cat var/.demo-password)
    export DEMO_PASSWORD
fi

php bin/console cache:clear --no-interaction
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration
php bin/console app:demo:charger --no-interaction
php bin/console assets:install public --no-interaction
chown -R www-data:www-data var/cache var/log
unset DEMO_PASSWORD

exec "$@"
