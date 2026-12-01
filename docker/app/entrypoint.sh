#!/bin/sh
# Prepares the app with the host's environment, then starts the command.
set -eu

cd /var/www/html

# A managed MySQL server's CA certificate arrives as a secret file only root can
# read. The certificate is public, so copy it where PHP can read it.
if [ -f /etc/secrets/mysql-ca.pem ]; then
    install -m 0644 /etc/secrets/mysql-ca.pem /usr/local/share/mysql-ca.pem
fi

if [ -n "${MYSQL_ATTR_SSL_CA:-}" ] && [ ! -f "$MYSQL_ATTR_SSL_CA" ]; then
    echo "MYSQL_ATTR_SSL_CA points to $MYSQL_ATTR_SSL_CA, which does not exist." >&2
    echo "Add the database CA certificate as a secret file named mysql-ca.pem." >&2
    exit 1
fi

# Apache builds redirects from this, so it takes APP_URL without a trailing slash.
public_url="${APP_URL:-http://localhost:${PORT}}"
export PUBLIC_URL="${public_url%/}"

php artisan optimize
php artisan migrate --force
# Safe to repeat: seeds the catalog, plus demo accounts and tickets in demo mode.
php artisan db:seed --force

# Visitors share the demo, so clear their changes if a day has passed.
if [ "${DEMO_MODE:-}" = "true" ]; then
    php artisan demo:reset --force --if-stale
fi

# The free plan has no shell, so a test error is sent from here on request.
if [ "${SENTRY_TEST_ON_START:-}" = "true" ]; then
    php artisan sentry:test || echo "The Sentry test error could not be sent." >&2
fi

chown -R www-data:www-data storage bootstrap/cache

exec "$@"
