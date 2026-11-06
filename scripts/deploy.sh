#!/usr/bin/env bash
# Runs on the server (called by .github/workflows/deploy.yml, or by hand).
# The server's .env decides which environment this is; this script never touches it.
set -euo pipefail

BRANCH="${BRANCH:-$(git rev-parse --abbrev-ref HEAD)}"
echo "Deploying ${BRANCH} in $(pwd)"

php artisan down --render="errors::503" --retry=30 || true
trap 'php artisan up' EXIT

git fetch --prune origin
git checkout "${BRANCH}"
git reset --hard "origin/${BRANCH}"

if [ "${BRANCH}" = "main" ]; then
  composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
else
  composer install --no-interaction --prefer-dist
fi

php artisan migrate --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force   # adds any new permissions
php artisan db:seed --class=MessageTemplateSeeder --force       # adds new message types only
php artisan filament:assets
php artisan storage:link || true
php artisan optimize:clear
php artisan optimize
php artisan filament:optimize || true
php artisan horizon:terminate || true   # Supervisor restarts workers on the new code
php artisan reverb:restart || true       # live operations centre WebSockets
php artisan queue:restart || true

echo "Deployed $(git rev-parse --short HEAD)"
