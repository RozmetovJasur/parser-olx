FROM php:8.2-fpm-alpine

# Tizim paketlari va PHP kengaytmalari (pgsql)
RUN apk add --no-cache postgresql-dev libzip-dev oniguruma-dev git unzip && \
    docker-php-ext-install pdo pdo_pgsql pgsql zip mbstring

# Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www

# Eslatma: kod va vendor bind-mount orqali keladi (docker-compose.yml).
# Dastlab bir marta: `docker compose exec app composer install`
EXPOSE 9000
CMD ["php-fpm"]
