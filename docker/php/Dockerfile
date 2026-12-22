FROM php:8.3-apache

RUN docker-php-ext-install pdo_mysql
COPY uploads.ini /usr/local/etc/php/conf.d/uploads.ini
RUN mkdir -p /var/www/uploads && chown www-data:www-data /var/www/uploads

WORKDIR /var/www/html
