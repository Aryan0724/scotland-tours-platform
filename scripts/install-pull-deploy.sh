#!/usr/bin/env bash
# One-off set-up of pull deploys on a server (run as the ubuntu user, which needs sudo):
#   bash scripts/install-pull-deploy.sh production http://132.226.189.1
# Needs a read-only deploy key for the repository in ~/.ssh (see docs/DEPLOYMENT.md) and the
# repository cloned at /opt/scotland-tours/src.
set -euo pipefail

TARGET="${1:-production}"
APP_URL="${2:-}"
BRANCH="release/${TARGET}"
SRC=/opt/scotland-tours/src

sudo tee /etc/systemd/system/scotland-tours-deploy.service >/dev/null <<UNIT
[Unit]
Description=Scotland Tours: deploy ${BRANCH} when it moves
After=network-online.target
Wants=network-online.target

[Service]
Type=oneshot
User=ubuntu
Environment=BRANCH=${BRANCH} TARGET=${TARGET} APP_PATH=/var/www/scotland-tours SRC=${SRC} APP_URL=${APP_URL}
# Run a copy, because the deploy updates the clone the script lives in.
ExecStart=/bin/bash -c 'cp ${SRC}/scripts/server-pull-deploy.sh /opt/scotland-tours/run-deploy.sh && exec bash /opt/scotland-tours/run-deploy.sh'
TimeoutStartSec=20min
UNIT

sudo tee /etc/systemd/system/scotland-tours-deploy.timer >/dev/null <<UNIT
[Unit]
Description=Scotland Tours: check for a new release every minute

[Timer]
OnBootSec=2min
OnUnitInactiveSec=1min
AccuracySec=10s

[Install]
WantedBy=timers.target
UNIT

sudo systemctl daemon-reload
sudo systemctl enable --now scotland-tours-deploy.timer
systemctl list-timers scotland-tours-deploy.timer --no-pager
