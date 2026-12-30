#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Installer Otomatis SAT BANTEK untuk LXC Proxmox (Ubuntu 22.04/24.04 / Debian 12)
# Domain target default: https://satbantek.cloud
# ==============================================================================

APP_DIR="/var/www/kantor-bantek"
REPO_URL="https://github.com/onezey6/KANTOR-SAT-BANTEK.git"
DOMAIN="${1:-satbantek.cloud}"
DB_NAME="kantor_bantek"
DB_USER="bantek_app"
DB_PASS="$(openssl rand -base64 24 | tr -dc 'A-Za-z0-9' | head -c 24)"

if [ "$(id -u)" -ne 0 ]; then
    echo "[GAGAL] Jalankan script ini sebagai root."
    exit 1
fi

echo "=================================================================="
echo "  INSTALASI SISTEM KOMANDO SAT BANTEK -> ${DOMAIN}"
echo "=================================================================="

export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y software-properties-common curl git unzip openssl ca-certificates lsb-release apt-transport-https

# Tambah repo PHP jika PHP >= 8.3 belum tersedia di repo bawaan
if ! apt-cache show php8.3-fpm >/dev/null 2>&1 && ! apt-cache show php8.4-fpm >/dev/null 2>&1; then
    if [ -f /etc/os-release ] && grep -qi "ubuntu" /etc/os-release; then
        add-apt-repository -y ppa:ondrej/php
        apt-get update -y
    else
        curl -sSLo /tmp/debsuryorg-archive-keyring.deb https://packages.sury.org/debsuryorg-archive-keyring.deb
        dpkg -i /tmp/debsuryorg-archive-keyring.deb
        echo "deb [signed-by=/usr/share/keyrings/deb.sury.org-php.gpg] https://packages.sury.org/php/ $(lsb_release -sc) main" > /etc/apt/sources.list.d/php.list
        apt-get update -y
    fi
fi

PHP_VER="8.3"
if apt-cache show php8.5-fpm >/dev/null 2>&1; then
    PHP_VER="8.5"
elif apt-cache show php8.4-fpm >/dev/null 2>&1; then
    PHP_VER="8.4"
fi

apt-get install -y \
    nginx mariadb-server \
    "php${PHP_VER}-fpm" "php${PHP_VER}-cli" "php${PHP_VER}-mysql" \
    "php${PHP_VER}-gd" "php${PHP_VER}-zip" "php${PHP_VER}-xml" \
    "php${PHP_VER}-mbstring" "php${PHP_VER}-curl" "php${PHP_VER}-bcmath" \
    "php${PHP_VER}-intl" "php${PHP_VER}-sqlite3"

if ! command -v composer >/dev/null 2>&1; then
    curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
fi

# Konfigurasi limit upload PHP (mendukung video editing PID s.d. 200 MB+)
PHP_INI="/etc/php/${PHP_VER}/fpm/conf.d/99-satbantek.ini"
cat > "${PHP_INI}" <<EOF
upload_max_filesize = 256M
post_max_size = 512M
memory_limit = 512M
max_execution_time = 300
max_input_time = 300
EOF

# Siapkan folder & jaga mount point storage/app (1 TB mp0) jika sudah terpasang
mkdir -p "${APP_DIR}"
if [ -d "${APP_DIR}/.git" ]; then
    cd "${APP_DIR}"
    git pull --rebase --autostash origin main
else
    if [ -d "${APP_DIR}/storage/app" ] && mountpoint -q "${APP_DIR}/storage/app"; then
        echo "[INFO] Mount point 1 TB terdeteksi di ${APP_DIR}/storage/app, clone ke folder sementara..."
        TMP_CLONE="/tmp/kantor-bantek-src"
        rm -rf "${TMP_CLONE}"
        git clone "${REPO_URL}" "${TMP_CLONE}"
        shopt -s dotglob
        for item in "${TMP_CLONE}"/*; do
            base="$(basename "$item")"
            if [ "$base" = "storage" ]; then
                mkdir -p "${APP_DIR}/storage/app/public" "${APP_DIR}/storage/framework/cache" "${APP_DIR}/storage/framework/sessions" "${APP_DIR}/storage/framework/views" "${APP_DIR}/storage/logs"
                cp -rn "${TMP_CLONE}/storage/"* "${APP_DIR}/storage/" 2>/dev/null || true
            else
                cp -a "$item" "${APP_DIR}/"
            fi
        done
        shopt -u dotglob
        rm -rf "${TMP_CLONE}"
    else
        rm -rf "${APP_DIR:?}/"*
        git clone "${REPO_URL}" "${APP_DIR}"
    fi
fi

cd "${APP_DIR}"

# Buat / sinkronkan database & user MariaDB
systemctl enable --now mariadb
mariadb -e "CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
if [ ! -f "${APP_DIR}/.env" ]; then
    mariadb -e "CREATE OR REPLACE USER '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';"
    mariadb -e "CREATE OR REPLACE USER '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';"
    mariadb -e "GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';"
    mariadb -e "GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';"
    mariadb -e "FLUSH PRIVILEGES;"
fi

# Install dependensi Laravel
COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction || COMPOSER_ALLOW_SUPERUSER=1 composer update --no-dev --optimize-autoloader --no-interaction

# Konfigurasi .env production
if [ ! -f "${APP_DIR}/.env" ]; then
    cp "${APP_DIR}/.env.example" "${APP_DIR}/.env"
    sed -i 's/^APP_ENV=.*/APP_ENV=production/' "${APP_DIR}/.env"
    sed -i 's/^APP_DEBUG=.*/APP_DEBUG=false/' "${APP_DIR}/.env"
    sed -i "s|^APP_URL=.*|APP_URL=https://${DOMAIN}|" "${APP_DIR}/.env"
    sed -i "s/^DB_DATABASE=.*/DB_DATABASE=${DB_NAME}/" "${APP_DIR}/.env"
    sed -i "s/^DB_USERNAME=.*/DB_USERNAME=${DB_USER}/" "${APP_DIR}/.env"
    sed -i "s/^DB_PASSWORD=.*/DB_PASSWORD=${DB_PASS}/" "${APP_DIR}/.env"
    {
        echo ""
        echo "SESSION_SECURE_COOKIE=true"
    } >> "${APP_DIR}/.env"
    php artisan key:generate --force --no-interaction
fi

# Migrasi, Seeder & Sinkronisasi 289 Akun Modul SDM
php artisan migrate --seed --force --no-interaction
php artisan sdm:sync-module-accounts || true
php artisan storage:link --no-interaction || true
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

chown -R www-data:www-data "${APP_DIR}"
chmod -R 775 "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache"

# Konfigurasi Nginx (Document Root -> /public, Upload Limit 512M)
cat > /etc/nginx/sites-available/satbantek <<EOF
server {
    listen 80 default_server;
    listen [::]:80 default_server;
    server_name ${DOMAIN} _;

    root ${APP_DIR}/public;
    index index.php index.html;

    client_max_body_size 512M;

    add_header X-Frame-Options "SAMEORIGIN" always;
    add_header X-Content-Type-Options "nosniff" always;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php${PHP_VER}-fpm.sock;
        fastcgi_read_timeout 300;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

rm -f /etc/nginx/sites-enabled/default
ln -sf /etc/nginx/sites-available/satbantek /etc/nginx/sites-enabled/satbantek
nginx -t
systemctl restart "php${PHP_VER}-fpm" nginx

LOCAL_IP="$(hostname -I | awk '{print $1}')"
echo ""
echo "=================================================================="
echo "  INSTALASI SELESAI!"
echo "=================================================================="
echo "  Akses Lokal   : http://${LOCAL_IP}"
echo "  Domain Target : https://${DOMAIN}"
echo "  Folder App    : ${APP_DIR}"
echo "  Storage Media : ${APP_DIR}/storage/app"
echo "  Database      : ${DB_NAME} (User: ${DB_USER})"
echo "=================================================================="
echo "  WAJIB: Segera login sebagai superadmin & ganti seluruh password bawaan!"
echo "=================================================================="
