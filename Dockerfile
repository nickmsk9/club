FROM php:8.5-fpm-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends libjpeg-dev libpng-dev libfreetype6-dev libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" gd mysqli pdo_mysql zip \
    && pecl install redis-6.4.0 \
    && docker-php-ext-enable redis \
    && php -r 'foreach (["curl", "gd", "mbstring", "mysqli", "redis", "zip"] as $ext) if (!extension_loaded($ext)) exit(1);' \
    && rm -rf /var/lib/apt/lists/*
