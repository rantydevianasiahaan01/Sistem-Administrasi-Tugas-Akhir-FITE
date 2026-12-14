#!/bin/sh
set -e
php artisan config:cache || echo "[peringatan] config:cache gagal, dilewati"
php artisan route:cache  || echo "[peringatan] route:cache gagal, dilewati"
php artisan view:cache   || echo "[peringatan] view:cache gagal, dilewati"
exec "$@"