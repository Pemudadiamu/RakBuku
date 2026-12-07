#!/bin/sh
set -e

echo "==> RakBuku Container Starting..."

# 1. Ensure .env exists in /app
if [ ! -f /app/.env ]; then
    if [ -f /app/.env.example ]; then
        echo "==> Initializing .env from .env.example..."
        cp /app/.env.example /app/.env
    else
        echo "==> Generating fallback .env file..."
        cat << 'EOF' > /app/.env
APP_NAME=RakBuku
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=http://localhost:6633
DB_CONNECTION=sqlite
DB_DATABASE=/data/database.sqlite
SESSION_DRIVER=database
CACHE_STORE=database
FILESYSTEM_DISK=local
LOG_CHANNEL=stderr
EOF
    fi
fi

# 2. Ensure storage and dedicated SQLite /data directory exist with read/write permissions
DB_FILE="${DB_DATABASE:-/data/database.sqlite}"
DB_DIR="$(dirname "$DB_FILE")"

mkdir -p /app/storage/app/public/covers \
         /app/storage/app/private/books \
         /app/storage/framework/cache/data \
         /app/storage/framework/sessions \
         /app/storage/framework/views \
         /app/storage/logs \
         "$DB_DIR"

touch "$DB_FILE"
chmod -R 777 /app/storage "$DB_DIR"

# 3. Handle APP_KEY (guarantee it is never empty)
if [ -z "$APP_KEY" ]; then
    ENV_KEY=$(grep -E "^APP_KEY=" /app/.env 2>/dev/null | cut -d'=' -f2-)
    if [ -z "$ENV_KEY" ]; then
        echo "==> Generating application key..."
        php artisan key:generate --force
        ENV_KEY=$(grep -E "^APP_KEY=" /app/.env 2>/dev/null | cut -d'=' -f2-)
    fi
    export APP_KEY="$ENV_KEY"
else
    if grep -q "^APP_KEY=" /app/.env 2>/dev/null; then
        sed -i "s|^APP_KEY=.*|APP_KEY=${APP_KEY}|" /app/.env
    else
        echo "APP_KEY=${APP_KEY}" >> /app/.env
    fi
fi

# 4. Recreate clean public/storage symlink for uploaded book covers
rm -rf /app/public/storage
php artisan storage:link || true

# 5. Clear any stale caches before running migrations
echo "==> Clearing cached configurations..."
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# 6. Run database migrations (always reads fresh /app/database/migrations from image)
echo "==> Running database migrations..."
php artisan migrate --force

# 7. Seed essential database tables if empty
echo "==> Seeding essential data..."
php artisan db:seed --force

# 8. Optimize caches for production
if [ "$APP_ENV" = "production" ]; then
    echo "==> Optimizing application caches..."
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

echo "==> RakBuku is ready! Starting web server on port 6633..."
exec "$@"
