#!/bin/sh
set -e

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views bootstrap/cache
chmod -R 775 storage bootstrap/cache

php artisan config:clear --no-interaction
php artisan route:clear --no-interaction
php artisan view:clear --no-interaction
php artisan event:clear --no-interaction

attempt=1
until php artisan migrate --force --no-interaction; do
    if [ "$attempt" -ge 5 ]; then
        echo "Database migration failed after $attempt attempts."
        exit 1
    fi

    echo "Database is not ready yet. Retrying migration in 5 seconds..."
    attempt=$((attempt + 1))
    sleep 5
done

php artisan db:seed --force --no-interaction

php artisan optimize --no-interaction

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"
