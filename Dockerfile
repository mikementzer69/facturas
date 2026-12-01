FROM webdevops/php-apache:8.2

ENV WEB_DOCUMENT_ROOT=/var/www/html/public
ENV PHP_DATE_TIMEZONE=America/El_Salvador

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .

RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache \
    && chown -R application:application storage bootstrap/cache

COPY docker/entrypoint.sh /entrypoint.d/99-laravel.sh
RUN sed -i 's/\r$//' /entrypoint.d/99-laravel.sh \
    && chmod +x /entrypoint.d/99-laravel.sh
