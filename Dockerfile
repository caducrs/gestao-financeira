# syntax=docker/dockerfile:1

# 1. Dependências PHP de produção
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# 2. Assets do front-end
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

# 3. Imagem final: só o necessário para rodar
FROM dunglas/frankenphp:php8.4-alpine AS runtime
RUN install-php-extensions pdo_pgsql pcntl opcache \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/opcache.ini "$PHP_INI_DIR/conf.d/opcache.ini"
WORKDIR /app
COPY --from=vendor /app .
COPY --from=assets /app/public/build public/build
RUN php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache /data /config \
    && chmod +x docker/entrypoint.sh
# Sem root em produção.
USER www-data
ENV PORT=8080
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=3s --start-period=20s CMD wget -qO /dev/null "http://127.0.0.1:${PORT}/up" || exit 1
ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["all"]
