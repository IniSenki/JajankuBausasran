FROM php:8.3-apache

# Install ekstensi PHP yang dibutuhkan JajanKu Bausasran
RUN apt-get update && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libonig-dev \
    && docker-php-ext-install -j$(nproc) \
        pdo_mysql \
        curl \
        mbstring \
        fileinfo \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

# Konfigurasi PHP produksi (batas upload 2 MB di app, server sedikit lebih longgar)
RUN { \
        echo 'upload_max_filesize=5M'; \
        echo 'post_max_size=8M'; \
        echo 'memory_limit=256M'; \
        echo 'max_execution_time=30'; \
        echo 'expose_php=Off'; \
        echo 'display_errors=Off'; \
        echo 'log_errors=On'; \
        echo 'error_log=/dev/stderr'; \
        echo 'date.timezone=Asia/Jakarta'; \
    } > /usr/local/etc/php/conf.d/jajanku.ini

# Aturan keamanan Apache & izinkan .htaccess di subfolder upload
RUN { \
        echo 'ServerTokens Prod'; \
        echo 'ServerSignature Off'; \
        echo '<Directory /var/www/html>'; \
        echo '    Options -Indexes +FollowSymLinks'; \
        echo '    AllowOverride All'; \
        echo '    Require all granted'; \
        echo '</Directory>'; \
        echo '<DirectoryMatch "^/var/www/html/(config|database|docker|includes|docs)(/|$)">'; \
        echo '    Require all denied'; \
        echo '</DirectoryMatch>'; \
        echo '<FilesMatch "\.(md|sql|zip|json|sh|log|env|gitignore|gitattributes)$">'; \
        echo '    Require all denied'; \
        echo '</FilesMatch>'; \
    } > /etc/apache2/conf-available/jajanku-security.conf \
    && a2enconf jajanku-security

WORKDIR /var/www/html
COPY . /var/www/html

# Pastikan tidak ada config/env.php lokal yang terbawa jika ter-build dari mesin dev
RUN rm -f /var/www/html/config/env.php \
    && chmod +x /var/www/html/docker/start.sh \
    && mkdir -p /var/www/html/assets/uploads/products /var/www/html/assets/uploads/umkm \
    && chown -R www-data:www-data /var/www/html/assets/uploads

# Railway menyediakan variabel PORT secara dinamis saat runtime
ENV PORT=8080
EXPOSE 8080

CMD ["/var/www/html/docker/start.sh"]
