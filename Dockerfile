# Staging image for SchoolPulse. NOT built on the development machine (no Docker available there).
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY vite.config.js ./
COPY resources ./resources
RUN npm run build

FROM php:8.4-fpm-alpine
RUN apk add --no-cache nginx supervisor libpng-dev libjpeg-turbo-dev libsodium-dev postgresql-dev sqlite-dev libzip-dev oniguruma-dev \
 && docker-php-ext-configure gd --with-jpeg \
 && docker-php-ext-install pdo_pgsql pdo_sqlite gd sodium zip mbstring opcache
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts
COPY . .
COPY --from=assets /app/public/build ./public/build
COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisord.conf
RUN composer dump-autoload --optimize --no-dev \
 && chown -R www-data:www-data storage bootstrap/cache \
 && php artisan config:clear
ENV APP_ENV=production APP_DEBUG=false APP_MODE=staging
EXPOSE 8080
HEALTHCHECK --interval=30s --timeout=3s CMD wget -qO- http://127.0.0.1:8080/health || exit 1
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]
