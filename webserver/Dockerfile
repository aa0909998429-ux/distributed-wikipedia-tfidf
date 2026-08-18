FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    libzip-dev \
    tzdata \
    && docker-php-ext-install zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

RUN ln -sf /usr/share/zoneinfo/Asia/Taipei /etc/localtime \
    && echo "Asia/Taipei" > /etc/timezone

COPY custom-php.ini /usr/local/etc/php/conf.d/custom-timezone.ini

RUN a2enmod rewrite

COPY . /var/www/html/

RUN mkdir -p /share && chmod 777 /share

RUN chown -R www-data:www-data /var/www/html \
    && chmod -R 755 /var/www/html

RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf

EXPOSE 80
