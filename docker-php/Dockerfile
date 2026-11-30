# Môi trường chạy thử bản PHP trên máy (giống host thật: Apache + .htaccess + PHP 8.2).
FROM php:8.2-apache
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers \
 && sed -i 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf
