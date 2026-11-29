#!/bin/sh
set -e

echo "==> RakBuku Container Starting..."

# Ensure storage directories exist and have proper permissions
mkdir -p /app/storage/framework/cache/data \
         /app/storage/framework/sessions \
         /app/storage/framework/views \
         /app/storage/logs \
         /app/database

touch /app/database/database.sqlite
chmod -R 775 /app/storage /app/database

# Generate APP_KEY if not already set
if [ -z "$APP_KEY" ]; then
    echo "==> Generating application key..."
    php artisan key:generate --force
fi

# Run database migrations
echo "==> Running database migrations..."
php artisan migrate --force

# Seed essential database tables if empty
echo "==> Seeding essential data..."
php artisan db:seed --force

# Cache configuration, routes, and views for optimal production performance
if [ "$APP_ENV" = "production" ]; then
    echo "==> Optimizing application caches..."
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

echo "==> RakBuku is ready! Starting web server..."
exec "$@"
