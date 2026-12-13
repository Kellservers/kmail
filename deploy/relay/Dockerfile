FROM php:8.4-apache AS runtime
RUN apt-get update && apt-get install -y --no-install-recommends \
    ca-certificates curl git unzip libicu-dev libonig-dev libzip-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring intl zip pcntl opcache \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction
COPY . .
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && composer dump-autoload --optimize --no-dev --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache
COPY deploy/relay/apache.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/relay/php.ini /usr/local/etc/php/conf.d/kmail-production.ini
COPY deploy/relay/entrypoint.sh /usr/local/bin/kmail-entrypoint
RUN chmod +x /usr/local/bin/kmail-entrypoint \
    && sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf
ENV PORT=8080
EXPOSE 8080
ENTRYPOINT ["kmail-entrypoint"]
CMD ["apache2-foreground"]
