FROM php:8.5-cli-alpine

# Instalar dependencias del sistema y de compilación para extensiones PHP 8.5
# Nota: en PHP 8.5, OPcache, curl, mbstring y xml vienen integrados en el core.
RUN apk add --no-cache \
        curl \
        git \
        unzip \
        icu-libs \
        icu-dev \
        libzip \
        libzip-dev \
        libxml2-dev \
        oniguruma-dev \
        postgresql-libs \
        postgresql-dev \
        nodejs \
        npm \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        linux-headers \
    && docker-php-ext-install -j$(nproc) \
        bcmath \
        intl \
        pdo_pgsql \
        pgsql \
        zip \
    && apk del .build-deps \
    && { \
        echo "opcache.enable=1"; \
        echo "opcache.enable_cli=1"; \
        echo "opcache.memory_consumption=128"; \
        echo "opcache.max_accelerated_files=10000"; \
        echo "opcache.revalidate_freq=60"; \
    } > /usr/local/etc/php/conf.d/99-tripeago-opcache.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json ./
RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist

COPY package.json vite.config.js ./
RUN npm install

COPY . .

RUN composer dump-autoload --optimize --no-dev \
    && npm run build \
    && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache/data storage/logs bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache \
    && php artisan view:cache

ENV PHP_CLI_SERVER_WORKERS=6

EXPOSE 8000

CMD ["sh", "-c", "php artisan config:cache && cd public && exec php -S 0.0.0.0:${PORT:-8000} ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php"]
