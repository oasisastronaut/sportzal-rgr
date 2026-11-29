FROM php:8.3-apache
RUN docker-php-ext-install pdo_mysql
RUN echo "date.timezone=Europe/Kyiv" > /usr/local/etc/php/conf.d/tz.ini
