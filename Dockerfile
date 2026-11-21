# syntax=docker/dockerfile:1

FROM dunglas/frankenphp:1.13.5-php8.4-alpine AS base

RUN apk add --no-cache \
    bash \
    curl \
    git \
    sqlite \
    unzip \
    && install-php-extensions \
    bcmath \
    exif \
    gd \
    intl \
    opcache \
    pcntl \
    pdo_sqlite \
    sqlite3 \
    zip

COPY --from=composer:2.11.2 /usr/bin/composer /usr/bin/composer

RUN { \
    echo "upload_max_filesize=10M"; \
    echo "post_max_size=12M"; \
    echo "memory_limit=256M"; \
    echo "expose_php=Off"; \
} > /usr/local/etc/php/conf.d/tiqnia.ini

COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh /etc/caddy/Caddyfile \
    && chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /app
EXPOSE 8080

FROM base AS dev
ENV APP_ENV=local
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]

FROM node:24.22.3-alpine AS assets
WORKDIR /build
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

FROM base AS prod
ENV APP_ENV=production
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts
COPY . .
COPY --from=assets /build/public/build ./public/build
RUN rm -rf legacy design docs tests playwright.config.ts \
    && php artisan package:discover --ansi || true \
    && php artisan filament:assets || true
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
