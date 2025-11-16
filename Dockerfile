FROM php:8.1-apache

# Install MySQL extensions and necessary tools
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Install MySQL client (optional, for debugging)
RUN apt-get update && apt-get install -y default-mysql-client

# Copy your application files
COPY . /var/www/html/

# Set proper permissions
RUN chown -R www-data:www-data /var/www/html

# Expose port
EXPOSE 80