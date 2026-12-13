#!/bin/sh
set -eu
for secret_name in APP_KEY DB_PASSWORD; do
    secret_path=$(printenv "${secret_name}_FILE" || true)
    if [ -n "$secret_path" ]; then
        [ -r "$secret_path" ] || { echo "Required secret file is unreadable: $secret_name" >&2; exit 1; }
        export "$secret_name=$(cat "$secret_path")"
    fi
done
[ -n "${APP_KEY:-}" ] || { echo 'Set a persistent APP_KEY secret before starting the relay.' >&2; exit 1; }
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
chown -R www-data:www-data storage bootstrap/cache
if [ -n "${FIREBASE_CREDENTIALS:-}" ] && [ -r "$FIREBASE_CREDENTIALS" ]; then
    mkdir -p storage/app/private
    firebase_copy=$(mktemp storage/app/private/firebase.XXXXXX)
    cp "$FIREBASE_CREDENTIALS" "$firebase_copy"
    chmod 600 "$firebase_copy"
    chown www-data:www-data "$firebase_copy"
    mv "$firebase_copy" storage/app/private/firebase-service-account.json
    export FIREBASE_CREDENTIALS=/var/www/html/storage/app/private/firebase-service-account.json
fi
if [ "${1:-}" = apache2-foreground ]; then
    php artisan config:cache --no-interaction
fi
exec docker-php-entrypoint "$@"
