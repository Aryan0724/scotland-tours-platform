#!/usr/bin/env bash
# Runs on the server after GitHub Actions has uploaded the new code (see
# .github/workflows/deploy.yml). Run it by hand from the app folder as the web user:
#   sudo -u www-data COMPOSER_HOME=/tmp/composer-www bash scripts/deploy.sh
# The server's .env decides which environment this is; this script never touches it.
set -euo pipefail

TARGET="${TARGET:-production}"
echo "Deploying $(cat REVISION 2>/dev/null || echo 'local copy') to ${TARGET} in $(pwd)"

php artisan down --render="errors::503" --retry=30 || true
trap 'php artisan up' EXIT

if [ "${TARGET}" = "production" ]; then
  composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
else
  composer install --no-interaction --prefer-dist
fi

php artisan migrate --force
php artisan db:seed --class=RolesAndPermissionsSeeder --force   # adds any new permissions
php artisan db:seed --class=MessageTemplateSeeder --force       # adds new message types only
php artisan db:seed --class=HelpdeskSeeder --force              # adds missing ticket categories
php artisan filament:assets
php artisan storage:link || true
php artisan optimize:clear
php artisan optimize
php artisan filament:optimize || true
php artisan horizon:terminate || true   # Supervisor restarts workers on the new code
php artisan reverb:restart || true      # live operations centre WebSockets
php artisan queue:restart || true

echo "Deployed $(cat REVISION 2>/dev/null || echo '')"
