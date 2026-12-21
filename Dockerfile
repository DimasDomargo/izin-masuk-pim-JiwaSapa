FROM php:8.4-apache

ENV TZ=Asia/Jakarta

# Zona waktu WIB, ekstensi PDO MySQL, serta modul Apache rewrite, headers, & remoteip
RUN ln -snf /usr/share/zoneinfo/$TZ /etc/localtime \
    && echo $TZ > /etc/timezone \
    && docker-php-ext-install pdo_mysql \
    && a2enmod headers rewrite remoteip \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && rm -rf /var/www/html/*

# Konfigurasi keamanan PHP & Apache (zz- agar dimuat setelah conf-enabled/security.conf bawaan Debian)
COPY docker/php.ini /usr/local/etc/php/conf.d/99-jiwasapa.ini
COPY docker/apache-security.conf /etc/apache2/conf-available/zz-jiwasapa-security.conf
RUN a2enconf zz-jiwasapa-security

# Salin aplikasi ke web root (.env & backups diabaikan lewat .dockerignore)
COPY . /var/www/html/
RUN chown -R www-data:www-data /var/www/html

HEALTHCHECK --interval=15s --timeout=5s --retries=5 \
    CMD curl -fsS http://127.0.0.1/public/index.php >/dev/null || exit 1

EXPOSE 80
