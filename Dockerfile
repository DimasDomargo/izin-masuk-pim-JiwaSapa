FROM php:8.4-apache

# Ekstensi yang dipakai aplikasi: PDO MySQL (database), mbstring (teks UTF-8).
# cURL dan OpenSSL sudah tersedia di image resmi PHP.
RUN docker-php-ext-install pdo_mysql mbstring \
    && rm -rf /var/www/html/*

# Salin seluruh aplikasi ke web root. .env tidak ikut (lihat .dockerignore);
# konfigurasi dikirim lewat environment di docker-compose.yml.
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

EXPOSE 80
