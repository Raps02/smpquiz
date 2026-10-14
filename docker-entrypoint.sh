#!/bin/sh
set -e

# Cache config, route, dan view biar loading enteng
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Jalankan Apache di foreground
exec apache2-foreground