#!/bin/sh
set -e

# Bersihkan cache lama (jauh lebih aman dibanding config:cache saat DB belum siap)
php artisan optimize:clear || true

# Jalankan Apache di foreground
exec apache2-foreground