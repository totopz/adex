# Use an official PHP image with a built-in web server
FROM php:8.3-cli-alpine

# Install system dependencies and PHP extensions
RUN apk add --no-cache bash postgresql-dev \
    && docker-php-ext-install pdo pdo_pgsql

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Set working directory
WORKDIR /app

# Copy Composer files and install dependencies
COPY composer.json .
RUN composer install --no-dev --optimize-autoloader

# Copy the application scripts
COPY mqtt_listener.php .
COPY rest_api.php .
