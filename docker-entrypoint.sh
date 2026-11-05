#!/bin/sh
set -e

echo "=========================================================="
echo "  🚀 Memulai SMP Quiz Deployment di Render..."
echo "=========================================================="

# 1. Konfigurasi Port Dinamis Apache dari $PORT (Render default: 10000)
TARGET_PORT="${PORT:-80}"
echo "==> [Apache] Konfigurasi listen port ke: ${TARGET_PORT}"
sed -i "s/Listen [0-9]*/Listen ${TARGET_PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${TARGET_PORT}>/" /etc/apache2/sites-available/*.conf

# 2. Teruskan environment variables ke worker process Apache
echo "==> [Apache] Sinkronisasi environment variables..."
env | grep -E '^(APP_|DB_|DATABASE_|SESSION_|CACHE_|QUEUE_|PORT|LOG_|REVERB_|PUSHER_|MAIL_|BREVO_)' >> /etc/apache2/envvars 2>/dev/null || true

# 3. Validasi & Auto-generate APP_KEY jika belum diset di Render Dashboard
if [ -z "$APP_KEY" ]; then
    echo "==> [Laravel] PERINGATAN: APP_KEY belum diset!"
    echo "==> [Laravel] Membuat APP_KEY sementara agar web tetap bisa berjalan..."
    export APP_KEY=$(php artisan key:generate --show)
    # Keamanan: nilai APP_KEY tidak dicetak ke log (log deploy dapat dibaca pihak lain).
    echo "==> [Laravel] TIPS: Buat APP_KEY permanen (php artisan key:generate --show) lalu simpan di Environment Variables Render."
    echo "==> [Laravel] Tanpa APP_KEY permanen, semua sesi login akan terputus setiap kali deploy."
fi

# 4. Deteksi dan konfigurasi Database
if [ -n "$DATABASE_URL" ]; then
    echo "==> [Database] Terdeteksi DATABASE_URL dari Environment Variables."
    if echo "$DATABASE_URL" | grep -qi '^mysql'; then
        export DB_CONNECTION="${DB_CONNECTION:-mysql}"
    else
        export DB_CONNECTION="${DB_CONNECTION:-pgsql}"
    fi
    export DB_URL="${DB_URL:-$DATABASE_URL}"
    echo "==> [Database] Menggunakan driver: ${DB_CONNECTION}"
fi

# Jika menggunakan SQLite, pastikan file database tersedia dan writable oleh www-data
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ] && [ -z "$DATABASE_URL" ] && [ -z "$DB_HOST" ]; then
    echo "==> [Database] Menggunakan SQLite lokal..."
    mkdir -p /var/www/html/database
    if [ ! -f /var/www/html/database/database.sqlite ]; then
        touch /var/www/html/database/database.sqlite
    fi
    chown -R www-data:www-data /var/www/html/database
    chmod -R 775 /var/www/html/database
    chmod 664 /var/www/html/database/database.sqlite
fi

# Pastikan permission folder storage dan cache selalu benar
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# 5. Buat storage symlink
echo "==> [Storage] Menghubungkan storage symlink..."
php artisan storage:link --force || true

# 6. Bersihkan cache bootstrap lama sebelum migrasi
echo "==> [Cache] Membersihkan cache lama..."
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# 7. Jalankan migrasi tabel database dengan retry jika database sedang starting up
echo "==> [Migrasi] Menjalankan database migrations..."
MAX_TRIES=5
COUNT=0
until php artisan migrate --force || [ $COUNT -ge $MAX_TRIES ]; do
    COUNT=$((COUNT + 1))
    if [ $COUNT -lt $MAX_TRIES ]; then
        echo "==> [Migrasi] Koneksi database belum siap, mencoba lagi dalam 3 detik ($COUNT/$MAX_TRIES)..."
        sleep 3
    else
        echo "==> [Migrasi] Gagal menjalankan migrasi setelah $MAX_TRIES percobaan."
    fi
done

# 7b. Admin pertama. Tidak ada pendaftaran mandiri, jadi akun admin dibuat dari
#     INITIAL_ADMIN_EMAIL + INITIAL_ADMIN_PASSWORD (hanya jika belum ada admin sama sekali).
#     Admin wajib mengganti kata sandi ini saat pertama masuk; setelah itu hapus kedua variabel dari dashboard.
if [ -n "$INITIAL_ADMIN_EMAIL" ] && [ -n "$INITIAL_ADMIN_PASSWORD" ]; then
    echo "==> [Admin] Memastikan akun admin pertama tersedia..."
    php artisan app:create-admin --if-none --must-change --no-interaction \
        --name="${INITIAL_ADMIN_NAME:-Administrator Sekolah}" \
        --email="$INITIAL_ADMIN_EMAIL" \
        --password="$INITIAL_ADMIN_PASSWORD" || echo "==> [Admin] Gagal membuat admin pertama (cek format email & panjang kata sandi)."
fi

# 8. Seed data pembelajaran awal (akun guru & paket kuis) jika diaktifkan (default: true)
# Keamanan: default dimatikan; seeder juga menolak membuat akun demo saat APP_ENV=production.
if [ "${SEED_ON_DEPLOY:-false}" = "true" ]; then
    echo "==> [Seeder] Mengisi data awal pembelajaran..."
    php artisan db:seed --class=EducationalDataSeeder --force || true
fi

# 9. Cache konfigurasi, rute, dan tampilan untuk performa optimal
echo "==> [Optimasi] Melakukan caching konfigurasi dan rute..."
php artisan config:cache || true
php artisan route:cache || true
php artisan view:cache || true

# 10. Konfigurasi Apache WebSocket Proxy dan jalankan daemon Laravel Reverb
if [ "${BROADCAST_CONNECTION:-reverb}" = "reverb" ] || [ -z "$PUSHER_APP_KEY" ]; then
    echo "==> [Reverb] Mengonfigurasi WebSocket Proxy Apache untuk Laravel Reverb..."
    if ! grep -q "ProxyPass /app" /etc/apache2/sites-available/*.conf 2>/dev/null; then
        sed -i '/<\/VirtualHost>/i \    ProxyPass /app ws://127.0.0.1:8080/app\n    ProxyPassReverse /app ws://127.0.0.1:8080/app\n    ProxyPass /apps http://127.0.0.1:8080/apps\n    ProxyPassReverse /apps http://127.0.0.1:8080/apps' /etc/apache2/sites-available/*.conf || true
    fi

    echo "==> [Reverb] Memulai daemon Laravel Reverb di 0.0.0.0:8080..."
    php artisan reverb:start --host=0.0.0.0 --port=8080 > /var/log/reverb.log 2>&1 &
    echo "==> [Reverb] Daemon Laravel Reverb berhasil berjalan di background."
fi

echo "=========================================================="
echo "  ✅ SMP Quiz Siap! Memulai Apache di port ${TARGET_PORT}"
echo "=========================================================="
exec apache2-foreground
