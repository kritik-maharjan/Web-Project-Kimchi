FROM php:8.2-apache

# Install mysqli + pdo_mysql
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Enable Apache rewrite
RUN a2enmod rewrite

# Copy project files into container
COPY . /var/www/html/

# Permissions (important for uploads)
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
