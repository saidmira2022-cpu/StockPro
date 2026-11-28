FROM php:8.2-apache

# Extensions PHP : MySQL + Redis
RUN docker-php-ext-install pdo pdo_mysql mysqli \
    && pecl install redis \
    && docker-php-ext-enable redis

COPY src/ /var/www/html/

EXPOSE 80
