FROM php:8.3-apache

RUN docker-php-ext-install mysqli \
    && a2enmod headers

WORKDIR /var/www/html
COPY index.php /var/www/html/index.php

RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
