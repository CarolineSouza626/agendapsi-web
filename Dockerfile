FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libsqlite3-dev \
    && docker-php-ext-install pdo_sqlite \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html

COPY public/ /var/www/html/
COPY src/ /var/www/src/
COPY database/ /var/www/database/

RUN chown -R www-data:www-data /var/www/database

EXPOSE 80
