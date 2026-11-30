#!/usr/bin/env bash
set -euo pipefail

APP_DIR="${1:-/var/www/laporan-tik}"
WEB_USER="${2:-www-data}"
WEB_GROUP="${3:-www-data}"

if [ ! -f "$APP_DIR/artisan" ]; then
  echo "Error: artisan tidak ditemukan di $APP_DIR"
  exit 1
fi

echo "==> Menyiapkan direktori storage & cache Laravel di $APP_DIR"
mkdir -p \
  "$APP_DIR/storage/app/public/evidence" \
  "$APP_DIR/storage/app/public/bukti" \
  "$APP_DIR/storage/app/public/agenda" \
  "$APP_DIR/storage/framework/cache/data" \
  "$APP_DIR/storage/framework/sessions" \
  "$APP_DIR/storage/framework/views" \
  "$APP_DIR/storage/logs" \
  "$APP_DIR/bootstrap/cache"

echo "==> Mengatur kepemilikan ($WEB_USER:$WEB_GROUP) dan izin standar folder/file proyek"
chown -R "$USER:$WEB_GROUP" "$APP_DIR"
find "$APP_DIR" -type d -not -path "*/.git/*" -exec chmod 755 {} +
find "$APP_DIR" -type f -not -path "*/.git/*" -exec chmod 644 {} +
chmod +x "$APP_DIR/artisan"

echo "==> Mengatur izin tulis penuh (775) pada storage/ dan bootstrap/cache/"
chown -R "$WEB_USER:$WEB_GROUP" "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"

if [ -f "$APP_DIR/.env" ]; then
  chmod 640 "$APP_DIR/.env"
  chown "$USER:$WEB_GROUP" "$APP_DIR/.env"
fi

echo "==> Memastikan symlink public/storage -> storage/app/public"
cd "$APP_DIR"
php artisan storage:link --force || php artisan storage:link || true

echo "Selesai! Semua izin proyek Laravel telah dikonfigurasi."