#!/bin/sh
set -eu
repo_dir=$(CDPATH= cd -- "$(dirname -- "$0")/../.." && pwd)
ssh_target=${1:-}
remote_dir=${2:-}
case "$ssh_target" in ''|-*|*[!A-Za-z0-9_.@-]*) echo 'Use an SSH alias or user@host as the first argument.' >&2; exit 1;; esac
case "$remote_dir" in
    /|/.|/..|*/../*|*/..|*[!A-Za-z0-9_./-]*) echo 'Use a dedicated absolute deployment directory without spaces or parent traversal.' >&2; exit 1;;
    /*) ;;
    *) echo 'Use an absolute deployment directory as the second argument.' >&2; exit 1;;
esac
command -v ssh >/dev/null
command -v rsync >/dev/null
ssh -o BatchMode=yes -o StrictHostKeyChecking=yes "$ssh_target" "mkdir -p -- '$remote_dir'"
rsync -az -e 'ssh -o BatchMode=yes -o StrictHostKeyChecking=yes' \
    --exclude=.git --exclude=.agents --exclude=.codex \
    --exclude=vendor --exclude=node_modules --exclude=storage \
    --exclude='.env' --exclude='.env.*' --exclude=.secrets \
    --exclude='bootstrap/cache/*.php' --exclude='auth.json' --exclude='*.key' \
    "$repo_dir/" "$ssh_target:$remote_dir/"
printf '%s\n' 'Backend uploaded. Existing hosting secrets, runtime data, and dependencies were retained.'
printf 'On the hosting server, prepare and start the relay from %s using deploy/relay/prepare.sh and start.sh.\n' "$remote_dir"
