# Use official PHP image with Apache
FROM php:8.2-apache

# Enable Apache rewrite module (important for clean URLs)
RUN a2enmod rewrite

# Install dependencies (example: composer, extensions)
RUN docker-php-ext-install pdo pdo_mysql

# Copy source code
COPY . /var/www/html/

# Expose Render's expected port
EXPOSE 10000

# Tell Apache to use PORT (Render sets this env var)
CMD ["apache2-foreground"]
