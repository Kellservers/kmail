#!/bin/sh
set -eu
repo_dir=$(CDPATH= cd -- "$(dirname -- "$0")/../.." && pwd)
cd "$repo_dir"
[ -f .env.relay ] || { echo 'Run deploy/relay/prepare.sh first.' >&2; exit 1; }
command -v docker >/dev/null || { echo 'Docker Engine and Docker Compose are required on the hosting server.' >&2; exit 1; }
# This validates configuration without printing resolved secrets.
docker compose --env-file .env.relay -f deploy/relay/compose.yaml config --quiet
docker compose --env-file .env.relay -f deploy/relay/compose.yaml up -d --build
