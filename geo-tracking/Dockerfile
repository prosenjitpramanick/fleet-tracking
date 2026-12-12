# Stage 1: Build Vite + Tailwind CSS assets inside Docker
FROM node:22-alpine AS assets

WORKDIR /app

COPY package.json package-lock.json vite.config.js ./
RUN npm ci

COPY resources ./resources
RUN mkdir -p public storage/framework/views && npm run build

# Stage 2: Laravel PHP/Apache Runtime
FROM php:8.4-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
    git \
    unzip \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql zip gd opcache pcntl \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install PHP dependencies first for better layer caching
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-scripts --prefer-dist --optimize-autoloader

# Copy application source and freshly built Vite assets
COPY . .
COPY --from=assets /app/public/build /var/www/html/public/build

# Ensure a baseline .env exists (overridden at runtime by docker-compose environment)
RUN rm -f bootstrap/cache/*.php \
    && cp -n .env.example .env || true \
    && composer dump-autoload --optimize --no-dev --no-scripts \
    && php artisan package:discover --ansi

# Configure Apache vhost and PHP runtime settings
COPY docker/app/apache-vhost.conf /etc/apache2/sites-available/000-default.conf
COPY docker/app/app.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/app/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# Prepare storage symlink and permissions
RUN mkdir -p /var/www/html/storage/app/public/dashcam \
        /var/www/html/storage/framework/cache/data \
        /var/www/html/storage/framework/sessions \
        /var/www/html/storage/framework/views \
        /var/www/html/storage/logs \
    && ln -sfn /var/www/html/storage/app/public /var/www/html/public/storage \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["apache2-foreground"]
