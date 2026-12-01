FROM composer:2 AS composer
FROM php:8.4-apache

ENV APP_ENV=prod APP_DEBUG=0

RUN apt-get update \
    && apt-get install -y --no-install-recommends unzip libicu-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql intl \
    && a2enmod rewrite \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer /usr/bin/composer /usr/local/bin/composer
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader \
    && chmod 755 docker/start.sh

ENTRYPOINT ["docker/start.sh"]
CMD ["apache2-foreground"]
