FROM php:8.5-fpm-bookworm

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        libicu-dev \
        libmagickwand-dev \
        libpq-dev \
        librabbitmq-dev \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j"$(nproc)" intl pdo_pgsql zip \
    && pecl install imagick-3.8.1 \
    && docker-php-ext-enable imagick \
    && yes '' | pecl install redis-6.3.0 \
    && docker-php-ext-enable redis \
    && yes '' | pecl install amqp-2.2.0 \
    && docker-php-ext-enable amqp \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-scripts

COPY . .

RUN composer dump-autoload --no-interaction --no-scripts \
    && mkdir -p var/cache var/log var/share \
    && chown -R www-data:www-data var

USER www-data

CMD ["php-fpm"]
