FROM php:8.3-apache
RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/*
RUN echo "date.timezone=Europe/Kyiv" > /usr/local/etc/php/conf.d/tz.ini \
    && printf 'display_errors=Off\nlog_errors=On\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/security.ini
COPY public/ /var/www/html/
COPY src/ /var/www/src/
