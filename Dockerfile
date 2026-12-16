FROM php:8.3-cli
RUN docker-php-ext-install pdo_mysql \
    && printf "opcache.enable=0\ndate.timezone=Asia/Bishkek\n" > /usr/local/etc/php/conf.d/99-app.ini
WORKDIR /var/www/html
CMD ["php", "-S", "0.0.0.0:8000", "-t", "/var/www/html"]
