FROM php:8.4-apache

# Ekstensi PDO MySQL untuk database. mbstring, curl, dan openssl sudah
# bawaan image resmi PHP, jadi tidak perlu dipasang lagi.
RUN docker-php-ext-install pdo_mysql \
    && rm -rf /var/www/html/*

# Salin seluruh aplikasi ke web root. .env tidak ikut (lihat .dockerignore);
# konfigurasi dikirim lewat environment di docker-compose.yml.
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
