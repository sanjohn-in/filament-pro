#!/usr/bin/env bash

set -Eeuo pipefail

APP_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

log() {
    printf '\n[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$1"
}

for command in git php composer npm; do
    if ! command -v "$command" >/dev/null 2>&1; then
        printf 'Required command not found: %s\n' "$command" >&2
        exit 1
    fi
done

if [[ -n "$(git status --porcelain)" ]]; then
    printf 'Working tree is not clean. Commit or stash changes before deploying.\n' >&2
    exit 1
fi

log 'Pulling latest code'
git pull --ff-only

log 'Installing PHP dependencies'
if [[ -f composer.lock ]]; then
    composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
else
    composer update --no-dev --prefer-dist --no-interaction --optimize-autoloader
fi

log 'Installing JavaScript dependencies'
if [[ -f package-lock.json ]]; then
    npm ci --no-audit --no-fund
else
    npm install --no-audit --no-fund
fi

log 'Building frontend assets'
npm run build

log 'Clearing Laravel caches'
php artisan optimize:clear

log 'Applying database migrations'
php artisan migrate --force

log 'Rebuilding Laravel caches'
php artisan config:cache
php artisan event:cache
php artisan view:cache
# Route caching is omitted because routes/web.php contains closure routes.

log 'Restarting queue workers'
php artisan queue:restart

log 'Deployment complete'
