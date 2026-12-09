FROM php:8.4-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev ca-certificates \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/* \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|' \
        /etc/apache2/sites-available/000-default.conf

ENV PGSSLROOTCERT=/etc/ssl/certs/ca-certificates.crt

COPY bootstrap.php ./
COPY config/ config/
COPY public/ public/
COPY repositories/ repositories/
COPY services/ services/
COPY views/ views/
