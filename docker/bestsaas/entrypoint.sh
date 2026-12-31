#!/bin/sh
# Prepares writable folders and an in-memory APP_KEY, then runs the given command.
set -e
cd /var/www/html
mkdir -p storage/app/private storage/app/public storage/logs \
    storage/framework/cache/data storage/framework/cache/locks storage/framework/sessions \
    storage/framework/testing storage/framework/views
if [ -z "$APP_KEY" ]; then
    APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
    export APP_KEY
fi
if [ "$1" = php ] && [ "$2" = artisan ] && [ ! -f vendor/autoload.php ]; then
    echo "BestSaaS: PHP dependencies are missing (the bestsaas_vendor volume is empty). See docs/bestsaas/LOCAL.md." >&2
    exit 78
fi
exec "$@"
