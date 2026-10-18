#!/bin/sh
set -e

# Bersihkan cache lama
php artisan optimize:clear || true

# Jalankan migrasi tabel MySQL secara otomatis
php artisan migrate --force || true

# Jalankan Apache di foreground
exec apache2-foreground