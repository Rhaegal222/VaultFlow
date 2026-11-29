# VaultFlow Backend - Production Dockerfile
# Multi-stage build

# Stage 1: Composer dependencies
FROM php:8.4.27-cli-alpine AS vendor

RUN apk add --no-cache libpq-dev libzip-dev \
    && docker-php-ext-install pdo pdo_pgsql zip bcmath
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-interaction --prefer-dist --optimize-autoloader

# Stage 2: Production image
FROM php:8.4.27-fpm-alpine AS production

# Install system dependencies
RUN apk add --no-cache \
    nginx \
    poppler-utils \
    util-linux \
    tesseract-ocr \
    tesseract-ocr-data-ita \
    tesseract-ocr-data-eng \
    supervisor \
    libpq-dev \
    libzip-dev \
    && docker-php-ext-install pdo pdo_pgsql zip opcache bcmath

# Copy PHP configuration
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini
COPY docker/nginx.conf /etc/nginx/http.d/default.conf
COPY docker/supervisord.conf /etc/supervisord.conf

WORKDIR /var/www/html

# Copy vendor from composer stage
COPY --from=vendor /app/vendor ./vendor

# Copy application code
COPY . .

# Set permissions
RUN chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

# Expose port
EXPOSE 80

CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]
