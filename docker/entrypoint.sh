#!/usr/bin/env bash
set -e

# Run standard Laravel caching if APP_KEY is present
if [ -n "$APP_KEY" ]; then
    echo "Running configuration and route cache..."
    php artisan config:cache || true
    php artisan route:cache || true
    php artisan view:cache || true
fi

# Run forward database migrations if DB is configured
if [ -n "$DB_HOST" ]; then
    echo "Running database migrations..."
    php artisan migrate --force || true
fi

# Configure PHP-FPM to listen on internal port 9001
# (prevents port conflicts when Railway or hosts route public traffic to PORT=9000)
sed -i "s/127\.0\.0\.1:9000/127.0.0.1:9001/g" /usr/local/etc/php-fpm.d/www.conf 2>/dev/null || true
sed -i "s/9000/9001/g" /usr/local/etc/php-fpm.d/zz-docker.conf 2>/dev/null || true

# Substitute HTTP port in Nginx (Railway provides PORT, e.g. 9000 or custom)
LISTEN_PORT="${PORT:-9000}"
echo "Configuring Nginx to listen on port ${LISTEN_PORT}..."
sed -i -E "s/listen [0-9]+;/listen ${LISTEN_PORT};/g" /etc/nginx/nginx.conf 2>/dev/null || sed -i "s/listen [0-9]*/listen ${LISTEN_PORT}/g" /etc/nginx/nginx.conf

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
