# syntax=docker/dockerfile:1

# 1. PHP packages
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# 2. CSS and JavaScript
FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci --ignore-scripts --no-audit --no-fund
COPY vite.config.js ./
COPY app ./app
COPY resources ./resources
RUN npm run build

# 3. The image that runs: one small web server with PHP inside
FROM dunglas/frankenphp:1-php8.5
RUN install-php-extensions pdo_mysql intl opcache pcntl \
    && setcap -r /usr/local/bin/frankenphp \
    && useradd --uid 1000 --create-home app
WORKDIR /app
COPY docker/php.ini $PHP_INI_DIR/conf.d/app.ini
COPY docker/Caddyfile /etc/frankenphp/Caddyfile
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/entrypoint
COPY --from=vendor --chown=app:app /app /app
COPY --from=assets --chown=app:app /app/public/build /app/public/build
RUN mkdir -p storage/app/private storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache /data/caddy /config/caddy \
    && chown -R app:app storage bootstrap/cache /data /config
USER app
EXPOSE 8080
HEALTHCHECK --interval=15s --timeout=5s --start-period=60s --retries=5 CMD curl -fsS http://127.0.0.1:8080/up || exit 1
ENTRYPOINT ["entrypoint"]
CMD ["web"]
