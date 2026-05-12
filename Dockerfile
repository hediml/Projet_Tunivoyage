FROM php:8.2-cli

RUN apt-get update && apt-get install -y \
    git unzip libicu-dev libzip-dev libpq-dev \
    libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install intl pdo pdo_pgsql zip gd \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . /app

RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
    && php bin/console cache:clear --env=prod \
    && php bin/console assets:install public --env=prod

ENV APP_ENV=prod
EXPOSE 10000

CMD sh -c "php -S 0.0.0.0:${PORT:-10000} -t public public/router.php"
     
