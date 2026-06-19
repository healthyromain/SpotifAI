FROM php:8.2-apache

# Extensions PHP pour MySQL
RUN docker-php-ext-install pdo pdo_mysql mysqli

# Activer rewrite (router.php)
RUN a2enmod rewrite

# Configuration Apache pour .htaccess
RUN echo '<Directory /var/www/html>\n\
    AllowOverride All\n\
    Require all granted\n\
</Directory>' > /etc/apache2/conf-available/override.conf \
    && a2enconf override

# Configuration PHP pour les uploads
RUN echo 'upload_max_filesize = 100M' >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo 'post_max_size = 100M' >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo 'max_execution_time = 300' >> /usr/local/etc/php/conf.d/uploads.ini \
    && echo 'memory_limit = 256M' >> /usr/local/etc/php/conf.d/uploads.ini

WORKDIR /var/www/html
