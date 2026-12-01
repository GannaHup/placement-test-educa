FROM php:7.2.19-apache@sha256:8998c3282da6293b47f60f605140c0d552eb489aa31b447bb3ff725e465211d5 AS runtime
RUN docker-php-ext-install pdo_mysql && a2enmod rewrite headers proxy proxy_http \
    && php -r 'exit(PHP_VERSION === "7.2.19" && extension_loaded("curl") ? 0 : 1);'
COPY docker/apache.conf /etc/apache2/sites-available/000-default.conf
COPY bootstrap/runtime.ini /usr/local/etc/php/conf.d/orderly.ini
WORKDIR /var/www/orderly
COPY --from=composer:2.11.3 /usr/bin/composer /usr/local/bin/composer
FROM composer:2.11.3 AS dependencies
WORKDIR /src
COPY composer.json composer.lock ./
# This stage only unpacks locked archives. The runtime below checks every extension.
RUN composer install --prefer-dist --no-interaction --no-progress --no-scripts --no-autoloader --ignore-platform-req=ext-pdo_mysql
FROM runtime AS app
COPY . .
COPY --from=dependencies /src/vendor ./vendor
RUN composer dump-autoload --optimize && composer check-platform-reqs
ENTRYPOINT ["sh","/var/www/orderly/docker/start.sh"]
CMD ["apache2-foreground"]
