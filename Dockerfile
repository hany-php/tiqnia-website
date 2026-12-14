# syntax=docker/dockerfile:1

FROM dunglas/frankenphp:1.14.0-php8.6-alpine AS base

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
    mbstring \
    pcntl \
    zip

COPY --from=composer:2.11.2 /usr/bin/composer /usr/bin/composer

RUN { \
    echo "upload_max_filesize=55M"; \
    echo "post_max_size=64M"; \
    echo "max_execution_time=180"; \
    echo "memory_limit=256M"; \
    echo "expose_php=Off"; \
    echo "opcache.enable=1"; \
    echo "opcache.memory_consumption=192"; \
    echo "opcache.interned_strings_buffer=16"; \
    echo "opcache.max_accelerated_files=32531"; \
    echo "realpath_cache_size=8192K"; \
    echo "realpath_cache_ttl=600"; \
} > /usr/local/etc/php/conf.d/tiqnia.ini

COPY docker/Caddyfile /etc/caddy/Caddyfile
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh /etc/caddy/Caddyfile \
    && chmod +x /usr/local/bin/entrypoint.sh

WORKDIR /app
EXPOSE 8080

FROM base AS dev
ENV APP_ENV=local
RUN apk add --no-cache nodejs npm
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
ENV APP_ENV=production \
    APP_DEBUG=false
RUN { \
    echo "opcache.validate_timestamps=0"; \
    echo "opcache.revalidate_freq=0"; \
    echo "opcache.jit=tracing"; \
    echo "opcache.jit_buffer_size=64M"; \
} > /usr/local/etc/php/conf.d/tiqnia-prod.ini
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts
COPY . .
COPY --from=assets /build/public/build ./public/build
RUN rm -rf design docs tests playwright.config.ts && find legacy -mindepth 1 -maxdepth 1 ! -name images -exec rm -rf {} + \
    && php artisan package:discover --ansi || true \
    && php artisan filament:assets || true
ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
