#!/bin/sh
set -eu
umask 077
repo_dir=$(CDPATH= cd -- "$(dirname -- "$0")/../.." && pwd)
cd "$repo_dir"
domain=${1:-}
credential=${2:-}
case "$domain" in
    ''|*[!A-Za-z0-9.-]*|.*|*..*|*.) echo 'Usage: sh deploy/relay/prepare.sh relay.example.com /absolute/path/service-account.json' >&2; exit 1;;
esac
case "$credential" in
    /*) [ -f "$credential" ] || { echo 'The server-side Firebase service-account file does not exist.' >&2; exit 1; };;
    *) echo 'Use an absolute path to the server-side Firebase service-account JSON.' >&2; exit 1;;
esac
command -v openssl >/dev/null
mkdir -p .secrets
chmod 700 .secrets
if [ ! -s .secrets/relay-app-key ]; then
    { printf 'base64:'; openssl rand -base64 32; } > .secrets/relay-app-key
fi
for file in relay-db-password relay-db-root-password; do
    if [ ! -s ".secrets/$file" ]; then openssl rand -hex 32 > ".secrets/$file"; fi
done
if [ ! -s .secrets/firebase-service-account.json ]; then
    cp "$credential" .secrets/firebase-service-account.json
fi
if [ ! -f .env.relay ]; then
    sed "s/relay.example.com/$domain/g" deploy/relay/env.example > .env.relay
fi
chmod 600 .env.relay .secrets/*
printf '%s\n' 'Relay configuration prepared. Existing keys, credentials, and database passwords were retained.'
printf '%s\n' 'Start with: sh deploy/relay/start.sh'
