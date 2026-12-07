FROM php:8.4-apache

RUN docker-php-ext-install pdo_mysql \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' \
        /etc/apache2/sites-available/000-default.conf

COPY bootstrap.php ./
COPY config/ config/
COPY public/ public/
COPY repositories/ repositories/
COPY services/ services/
COPY views/ views/
