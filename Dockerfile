FROM dunglas/frankenphp:1-php8.4-alpine

ENV LOG_CHANNEL=stderr

RUN apk add --no-cache ca-certificates \
    && install-php-extensions intl opcache pdo_mysql zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY backend ./backend
COPY public ./public
COPY Caddyfile /etc/caddy/Caddyfile

RUN mkdir -p \
        backend/storage/app/private \
        backend/storage/app/public \
        backend/storage/framework/cache/data \
        backend/storage/framework/sessions \
        backend/storage/framework/views \
        backend/storage/logs \
        backend/bootstrap/cache \
    && composer install \
        --working-dir=/var/www/html/backend \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader \
    && php backend/artisan view:cache \
    && chown -R www-data:www-data backend/storage backend/bootstrap/cache

USER www-data

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
