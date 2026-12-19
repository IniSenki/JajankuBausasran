#!/usr/bin/env bash
set -euo pipefail

# Gunakan PORT dari Railway (fallback 8080)
PORT="${PORT:-8080}"
echo "listen_port=${PORT}"

# Hindari konflik multi-MPM Apache jika ada
if [ -L /etc/apache2/mods-enabled/mpm_event.load ]; then
    a2dismod mpm_event >/dev/null 2>&1 || true
fi
if [ -L /etc/apache2/mods-enabled/mpm_worker.load ]; then
    a2dismod mpm_worker >/dev/null 2>&1 || true
fi
a2enmod mpm_prefork >/dev/null 2>&1 || true

# Arahkan Apache Listen & VirtualHost ke PORT runtime
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Pastikan folder upload & proteksi .htaccess tersedia (penting saat Railway Volume baru di-mount)
mkdir -p /var/www/html/assets/uploads/products /var/www/html/assets/uploads/umkm
if [ ! -f /var/www/html/assets/uploads/.htaccess ]; then
    cat > /var/www/html/assets/uploads/.htaccess <<'EOF'
<FilesMatch "\.(php|phtml|php3|php4|php5|php7|php8|phar|cgi|pl|py|sh|exe)$">
    Require all denied
</FilesMatch>
Options -Indexes -ExecCGI
EOF
fi
chown -R www-data:www-data /var/www/html/assets/uploads || true
chmod -R 775 /var/www/html/assets/uploads || true

# Inisialisasi database otomatis (idempoten — hanya jalan bila tabel users belum ada)
AUTO_INIT="${AUTO_INIT_DB:-false}"
if [ "${AUTO_INIT}" = "true" ] || [ "${AUTO_INIT}" = "1" ]; then
    echo "Memeriksa inisialisasi database Railway..."
    php /var/www/html/docker/init_db.php || echo "PERINGATAN: Inisialisasi DB otomatis gagal sementara (lanjut start Apache)."
fi

exec apache2-foreground
