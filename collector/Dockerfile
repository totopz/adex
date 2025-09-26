# Use an official PHP image with required extensions
FROM php:8.3-cli-alpine

# Install system dependencies and PHP extensions
RUN apk add --no-cache bash \
    && docker-php-ext-install posix

# Install Composer
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer

# Set working directory
WORKDIR /app

# Copy Composer files and install dependencies
COPY composer.json .
RUN composer install --no-dev --optimize-autoloader

# Copy the collector script
COPY collector.php .

# Command to run the collector script
CMD ["php", "collector.php"]
