#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Auto-Update Daemon Script untuk Proxmox CT 114 (satbantek.cloud)
# Mengecek GitHub origin/main tiap 2 menit via cron; hanya bekerja jika ada commit baru.
# ==============================================================================

APP_DIR="/var/www/kantor-bantek"
LOCK_FILE="/tmp/satbantek-autoupdate.lock"
LOG_FILE="/var/log/satbantek-autoupdate.log"

exec 200>"${LOCK_FILE}"
flock -n 200 || exit 0

cd "${APP_DIR}"
git config --global --add safe.directory "${APP_DIR}" >/dev/null 2>&1 || true

git fetch origin main --quiet || exit 0

LOCAL_HASH="$(git rev-parse HEAD)"
REMOTE_HASH="$(git rev-parse origin/main)"

if [ "${LOCAL_HASH}" = "${REMOTE_HASH}" ]; then
    exit 0
fi

echo "[$(date '+%Y-%m-%d %H:%M:%S')] Update terdeteksi: ${LOCAL_HASH:0:7} -> ${REMOTE_HASH:0:7}" >> "${LOG_FILE}"

CHANGED_FILES="$(git diff --name-only "${LOCAL_HASH}" "${REMOTE_HASH}")"

git pull --ff-only origin main >> "${LOG_FILE}" 2>&1

if echo "${CHANGED_FILES}" | grep -qE '^composer\.(json|lock)$'; then
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] composer berubah, menjalankan composer install..." >> "${LOG_FILE}"
    COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --optimize-autoloader --no-interaction >> "${LOG_FILE}" 2>&1 \
        || COMPOSER_ALLOW_SUPERUSER=1 composer update --no-dev --optimize-autoloader --no-interaction >> "${LOG_FILE}" 2>&1
fi

php artisan migrate --force --no-interaction >> "${LOG_FILE}" 2>&1
php artisan optimize:clear >> "${LOG_FILE}" 2>&1
php artisan config:cache >> "${LOG_FILE}" 2>&1
php artisan route:cache >> "${LOG_FILE}" 2>&1
php artisan view:cache >> "${LOG_FILE}" 2>&1

chown -R www-data:www-data "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache"
chmod -R 775 "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache"

echo "[$(date '+%Y-%m-%d %H:%M:%S')] Update selesai ke ${REMOTE_HASH:0:7}" >> "${LOG_FILE}"
