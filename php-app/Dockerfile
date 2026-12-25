FROM php:8.2-apache

# Install PDO MySQL extension and enable Apache rewrite/headers
RUN docker-php-ext-install pdo_mysql \
    && a2enmod rewrite headers

# Copy app into Apache document root
COPY . /var/www/html/

# Allow .htaccess overrides
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Render injects $PORT (default 10000); configure Apache to listen on it at startup
CMD sh -c 'PORT=${PORT:-10000}; sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf && sed -i "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground'
