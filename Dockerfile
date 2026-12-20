FROM node:24-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
COPY public ./public
RUN npm run build

FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --prefer-dist --no-interaction --no-scripts --no-autoloader --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

FROM php:8.5-fpm-bookworm

RUN apt-get update \
 && apt-get install -y --no-install-recommends \
      nginx supervisor \
      libpq-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev libzip-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j"$(nproc)" pdo_pgsql gd pcntl bcmath zip \
 && apt-get purge -y --auto-remove libpq-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libfreetype6-dev libzip-dev \
 && apt-get install -y --no-install-recommends libpq5 libpng16-16 libjpeg62-turbo libwebp7 libfreetype6 libzip4 \
 && rm -rf /var/lib/apt/lists/*

COPY docker/php.ini /usr/local/etc/php/conf.d/zz-fecho.ini
COPY docker/php-fpm.conf /usr/local/etc/php-fpm.d/zz-fecho.conf
COPY docker/nginx.conf /etc/nginx/sites-available/default
COPY docker/supervisord.conf /etc/supervisor/conf.d/fecho.conf
COPY docker/entrypoint.sh /usr/local/bin/fecho-entrypoint

WORKDIR /var/www/html
COPY --from=vendor /app /var/www/html
COPY --from=assets /app/public/build /var/www/html/public/build

RUN chmod +x /usr/local/bin/fecho-entrypoint \
 && php artisan package:discover --ansi \
 && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 80 8080
ENTRYPOINT ["fecho-entrypoint"]
