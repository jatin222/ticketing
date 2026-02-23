FROM php:8.2-fpm

RUN apt-get update && apt-get install -y \
    git \
    curl \
    zip \
    unzip \
    libzip-dev \
    libonig-dev \
    libpng-dev

RUN docker-php-ext-install pdo pdo_mysql mbstring zip exif pcntl

# Install the phpredis extension for Redis queue/cache support
RUN pecl install redis && docker-php-ext-enable redis

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Install Node.js 22 LTS (via NodeSource) so npm/vite run inside the container
RUN curl -fsSL https://deb.nodesource.com/setup_22.x | bash - \
    && apt-get install -y nodejs

WORKDIR /var/www
