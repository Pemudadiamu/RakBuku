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

# Set server name to HTTP port 6633 for standalone container operation
ENV SERVER_NAME=":6633"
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

# Configure PHP limits for up to 20MB PDF/TXT community book uploads
RUN printf "upload_max_filesize = 25M\npost_max_size = 30M\nmemory_limit = 256M\n" \
    > /usr/local/etc/php/conf.d/rakbuku.ini

WORKDIR /app

# Copy application files and built dependencies
COPY --from=composer /app /app
COPY --from=frontend /app/public/build /app/public/build

# Ensure .env exists in container image
RUN if [ ! -f /app/.env ] && [ -f /app/.env.example ]; then cp /app/.env.example /app/.env; fi

# Copy startup entrypoint script (normalize LF line endings for Windows hosts)
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh && chmod +x /usr/local/bin/entrypoint.sh

# Expose HTTP port 6633
EXPOSE 6633

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
