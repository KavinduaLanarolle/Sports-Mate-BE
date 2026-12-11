#!/bin/sh
set -e
# Render sets $PORT; Apache listens on it.
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Render's blueprint generates APP_KEY_SEED; turn it into a valid Laravel key so nobody has to paste one.
if [ -z "$APP_KEY" ] && [ -n "$APP_KEY_SEED" ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(hash("sha256", getenv("APP_KEY_SEED"), true));')"
fi
# Use the public Render URL unless APP_URL is set.
if [ -z "$APP_URL" ] && [ -n "$RENDER_EXTERNAL_URL" ]; then
    export APP_URL="$RENDER_EXTERNAL_URL"
fi

php artisan migrate --force
# The seeder is idempotent: it keeps the admin login and sample venues in place.
php artisan db:seed --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Releases unpaid holds every minute (no separate cron on the free plan).
su -s /bin/sh www-data -c "php artisan schedule:work" &

exec apache2-foreground
