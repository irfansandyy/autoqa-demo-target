FROM composer:2 AS composer

FROM php:8.5-apache-bookworm AS build

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY . .
RUN mkdir -p bootstrap/cache storage/framework/views \
    && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

FROM php:8.5-apache-bookworm

COPY --from=build /var/www/html/ /var/www/html/
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/autoqa-entrypoint

RUN mkdir -p storage/app storage/framework/cache/data storage/framework/sessions storage/logs \
    && chown root:root /var/www/html \
    && chmod 0755 /var/www/html \
    && chown -R www-data:www-data storage bootstrap/cache \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

ENTRYPOINT ["autoqa-entrypoint"]
CMD ["apache2-foreground"]
