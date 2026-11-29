# ==============================================================================
# Stage 1: Build Frontend Assets (Vite)
# ==============================================================================
FROM node:20-alpine AS frontend
WORKDIR /app
COPY package*.json ./
RUN npm ci --prefer-offline || npm install
COPY . .
RUN npm run build

# ==============================================================================
# Stage 2: Install Composer Dependencies
# ==============================================================================
FROM composer:2 AS composer
WORKDIR /app
COPY composer*.json ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts --ignore-platform-req=php+
COPY . .
RUN composer dump-autoload --optimize --no-dev --ignore-platform-req=php+

# ==============================================================================
# Stage 3: Ultra-Lightweight Production Server (FrankenPHP on Alpine Linux)
# Single container with Caddy + PHP 8.4 built-in (~120MB, memory ~35MB)
# ==============================================================================
FROM dunglas/frankenphp:1-php8.4-alpine AS runner

# Set server name to HTTP for standalone container operation
ENV SERVER_NAME="http://"
ENV APP_ENV="production"
ENV APP_DEBUG="false"

# Install PHP extensions required by Laravel and SQLite
RUN install-php-extensions \
    pdo_sqlite \
    sqlite3 \
    bcmath \
    intl \
    zip \
    opcache

WORKDIR /app

# Copy application files and built dependencies
COPY --from=composer /app /app
COPY --from=frontend /app/public/build /app/public/build

# Ensure .env exists in container image
RUN if [ ! -f /app/.env ] && [ -f /app/.env.example ]; then cp /app/.env.example /app/.env; fi

# Copy startup entrypoint script
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Expose standard HTTP port
EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
