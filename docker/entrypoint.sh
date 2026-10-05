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

# Substitute PORT in Nginx if provided by Render ($PORT)
if [ -n "$PORT" ]; then
    sed -i "s/listen 80;/listen ${PORT};/g" /etc/nginx/nginx.conf
fi

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
