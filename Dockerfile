FROM php:8.0-fpm

# Установка зависимостей
RUN apt-get update && apt-get install -y \
    libjpeg-dev \
    libpng-dev \
    libfreetype6-dev \
    libonig-dev \
    libzip-dev \
    zlib1g-dev \
    libssl-dev \
    pkg-config \
    zip \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install gd mysqli pdo pdo_mysql zip \
    && pecl install redis-6.2.0 \
    && docker-php-ext-enable redis
RUN echo "short_open_tag=On" > "$PHP_INI_DIR/conf.d/club.ini"
