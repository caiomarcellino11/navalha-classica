FROM php:8.3-apache-bookworm AS backend

RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libonig-dev libzip-dev libicu-dev \
    && docker-php-ext-install \
        pdo_pgsql mbstring zip bcmath intl opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /var/www/html

COPY . .

RUN composer install \
    --no-dev \
    --prefer-dist \
    --no-interaction \
    --optimize-autoloader

FROM node:24-bookworm-slim AS frontend

WORKDIR /app

COPY . .
COPY --from=backend /var/www/html/vendor ./vendor

RUN npm ci && npm run build

FROM backend AS production

COPY --from=frontend /app/public/build ./public/build

RUN a2enmod rewrite \
    && sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:10000>/' /etc/apache2/sites-available/000-default.conf \
    && sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/html/public>\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache

ENV PORT=10000

EXPOSE 10000

CMD ["sh", "-c", "php artisan migrate --force && exec apache2-foreground"]