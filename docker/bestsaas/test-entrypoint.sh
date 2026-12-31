#!/bin/sh
# Copies the code (never the inherited .env files, storage or builds) to /app, then runs the given command there.
set -e
cd /src
# One copy per folder, side by side: reading many small files through the Windows mount is the slow part.
for item in app bootstrap config database docker docs public resources routes screenshot-service tests; do
    tar cf - --exclude=node_modules --exclude=public/hot --exclude=public/build --exclude=bootstrap/cache "$item" | tar xf - -C /app &
done
find . -maxdepth 1 -type f ! -name '.env*' -exec cp {} /app/ \;
wait
cp /src/docker/bestsaas/app.env /app/.env
cp /src/docker/bestsaas/app.env /app/.env.testing
cd /app
mkdir -p bootstrap/cache storage/app/private storage/app/public storage/logs storage/framework/cache/data \
    storage/framework/sessions storage/framework/testing storage/framework/views
APP_KEY="base64:$(head -c 32 /dev/urandom | base64)"
export APP_KEY
exec "$@"
