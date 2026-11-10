#!/usr/bin/env bash
# Pull deploy: the server fetches its own code from GitHub with a read-only deploy key and
# deploys when its release branch moves. GitHub Actions moves that branch (release/production
# from main, release/development from develop) only after CI has passed.
#
# Installed by scripts/install-pull-deploy.sh as a systemd timer that runs every minute as the
# ubuntu user. Logs: journalctl -u scotland-tours-deploy. Run by hand: sudo systemctl start
# scotland-tours-deploy.
set -euo pipefail

BRANCH="${BRANCH:-release/production}"
TARGET="${TARGET:-production}"
APP_PATH="${APP_PATH:-/var/www/scotland-tours}"
SRC="${SRC:-/opt/scotland-tours/src}"
APP_URL="${APP_URL:-}"

exec 9>"$(dirname "$SRC")/deploy.lock"
flock -n 9 || exit 0 # a deploy is already running

cd "$SRC"
git fetch -q origin "+refs/heads/${BRANCH}:refs/remotes/origin/${BRANCH}" 2>/dev/null || exit 0 # not released yet
new=$(git rev-parse "origin/${BRANCH}")
current=$(cat "$APP_PATH/REVISION" 2>/dev/null || true)
[ "$new" = "$current" ] && exit 0

echo "Deploying ${new::7} (${BRANCH}) to ${TARGET}; was ${current:0:7}"
git reset -q --hard "$new"

up() { sudo -u www-data php "$APP_PATH/artisan" up >/dev/null 2>&1 || true; }
sudo -u www-data php "$APP_PATH/artisan" down --render=errors::503 --retry=30 >/dev/null 2>&1 || true

if ! sudo rsync -rlptc --delete --exclude-from=scripts/deploy-exclude.txt --exclude=/REVISION ./ "$APP_PATH/"; then
  echo "Upload failed; the site is back up on the previous code"; up; exit 1
fi
sudo chown -R www-data:www-data "$APP_PATH"

if ! (cd "$APP_PATH" && sudo -u www-data COMPOSER_HOME=/tmp/composer-www TARGET="$TARGET" bash scripts/deploy.sh); then
  echo "Deploy of ${new::7} failed (see above). It will be tried again on the next run."; up; exit 1
fi

# Only now is the deploy recorded, so a failed one is retried.
echo "$new" | sudo -u www-data tee "$APP_PATH/REVISION" >/dev/null

if [ -n "$APP_URL" ]; then
  code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 20 "$APP_URL/up" || true)
  echo "Health check $APP_URL/up: $code"
fi
echo "Deployed ${new::7}"
