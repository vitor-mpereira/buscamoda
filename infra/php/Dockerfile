FROM php:8.4-fpm-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev libzip-dev libfcgi-bin libjpeg62-turbo-dev libpng-dev libwebp-dev unzip \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install -j2 pdo_pgsql zip pcntl gd exif \
    && pecl install redis-6.2.0 \
    && docker-php-ext-enable redis \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY health.conf /usr/local/etc/php-fpm.d/zz-health.conf
COPY uploads.ini /usr/local/etc/php/conf.d/zz-uploads.ini
WORKDIR /var/www/html
RUN install -d -o www-data -g www-data storage/app storage/app/private storage/app/public
USER www-data
