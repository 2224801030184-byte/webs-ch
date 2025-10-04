FROM php:8.3-apache

# Install common PHP extensions (tune if you need others)
RUN apt-get update && apt-get install -y \
    unzip libzip-dev \
    && docker-php-ext-install pdo pdo_mysql zip

# Copy app into Apache docroot
WORKDIR /var/www/html
COPY . /var/www/html

# Enable .htaccess / rewrites if needed
RUN a2enmod rewrite

# Make Apache listen to Railway's $PORT
RUN sed -ri -e 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf
ENV PORT=8080
