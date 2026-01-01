# Multi-stage Dockerfile for production
# 1) Build assets with Node
# 2) Install PHP dependencies with Composer
# 3) Final image: PHP-FPM + Nginx serving the Symfony `public/` directory

FROM node:18-bullseye AS node_builder
WORKDIR /app
COPY package*.json yarn.lock package-lock.json* ./
RUN npm ci --prefer-offline --no-audit
COPY . .
RUN npm run build

FROM composer:2 AS composer_builder
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --optimize-autoloader --prefer-dist
COPY --from=node_builder /app/public /app/public
COPY . /app
RUN rm -rf var/cache/*

FROM php:8.2-fpm-bullseye
RUN apt-get update && apt-get install -y --no-install-recommends \
    nginx \
    libpng-dev \
    libzip-dev \
    zip \
    unzip \
    git \
 && docker-php-ext-install pdo pdo_pgsql gd zip \
 && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY --from=composer_builder /app /var/www/html
RUN chown -R www-data:www-data /var/www/html

# Nginx config
COPY docker/nginx.conf /etc/nginx/sites-available/default

EXPOSE 80

# Start PHP-FPM (background) then run nginx in foreground
CMD ["bash","-lc","php-fpm -D && nginx -g 'daemon off;'"]
