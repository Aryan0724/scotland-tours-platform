# Environments and deployment

| Branch | Environment | Gets there by | Deploys to |
| --- | --- | --- | --- |
| `develop` | development | approved pull request | the development server (once `DEV_*` secrets exist) |
| `main` | production | approved pull request from `develop` (or `hotfix/*`) | the production server (the current Oracle server, by pull deploy) |

Work happens on feature branches (`feature/...`) opened as pull requests into `develop`. A
release is a pull request from `develop` into `main`.

## How it works
The repository is private on GitHub Free, which has no branch protection or environment
approvals for private repos, so the rules live in the workflows:

- `.github/workflows/ci.yml` runs on every pull request and push: domain checks, Pint,
  Larastan (with `phpstan-baseline.neon` for findings that predate CI) and Pest.
- `.github/workflows/auto-merge.yml`: when someone with write access approves a pull request
  (a review "Approve", or the label **approved** on your own pull requests, since GitHub does
  not let you review those), it waits for CI to pass on that exact commit, merges it and
  starts the deploy. New commits remove the label. `main` only accepts `develop` or `hotfix/*`.
- `.github/workflows/deploy.yml` runs CI again, puts the site in maintenance mode, uploads the
  code over SSH with rsync (`scripts/deploy-exclude.txt` lists what is never uploaded or
  deleted: `.env`, `storage`, `vendor`...), then runs `scripts/deploy.sh` on the server
  (composer install, migrations, seeders for new permissions and messages, caches, restart of
  Horizon and Reverb) and checks `/up`. If a step fails the site is brought back up.
- Please do not push straight to `main`: it deploys immediately (after CI) without review.

## Pull deploys (the current Oracle server)
The Oracle server pulls its own code, so GitHub holds no key to it:

- The server has a read-only **deploy key** for this repository (`~ubuntu/.ssh/github_deploy`,
  listed in Settings › Deploy keys) and a clone in `/opt/scotland-tours/src`.
- After CI passes on `main`, the deploy workflow's **release** job moves the branch
  `release/production` to that commit (`develop` moves `release/development`).
- A systemd timer (`scotland-tours-deploy.timer`, every minute) runs
  `scripts/server-pull-deploy.sh`. When the release branch has moved it puts the site in
  maintenance mode, copies the code into `/var/www/scotland-tours` with the same exclude list,
  runs `scripts/deploy.sh`, writes `REVISION` and checks `/up`. A failed deploy brings the site
  back up and is retried on the next run.
- Logs: `journalctl -u scotland-tours-deploy -n 100`. Deploy now: `sudo systemctl start scotland-tours-deploy`.
  Pause deploys: `sudo systemctl stop scotland-tours-deploy.timer`.
- Set up on a new server: add a deploy key, clone into `/opt/scotland-tours/src`, then
  `bash scripts/install-pull-deploy.sh production https://your-domain`.
- `.github/workflows/server-diff.yml` compares a server with GitHub without changing anything
  (needs the SSH secrets below); on this server the same check is
  `sudo rsync -rlcn --delete -i --exclude-from=src/scripts/deploy-exclude.txt src/ /var/www/scotland-tours/`
  from `/opt/scotland-tours`.

## Repository secrets (Settings › Secrets and variables › Actions)
One set per environment. An environment without `*_SSH_HOST` is skipped.

| Secret | Production (now) | Development |
| --- | --- | --- |
| `PROD_SSH_HOST` / `DEV_SSH_HOST` | `132.226.189.1` | dev server address |
| `PROD_SSH_USER` / `DEV_SSH_USER` | `ubuntu` (needs passwordless sudo) | |
| `PROD_SSH_KEY` / `DEV_SSH_KEY` | private key of a key pair made for GitHub Actions | |
| `PROD_APP_PATH` / `DEV_APP_PATH` | `/var/www/scotland-tours` | |
| `PROD_APP_URL` / `DEV_APP_URL` | `http://132.226.189.1` | |
| `PROD_SSH_PORT` / `DEV_SSH_PORT` | optional, default 22 | |

Each server has its own `.env` (never in git): its own database, `APP_ENV`, `APP_URL`, Stripe
keys (test keys on dev, live on production), Reverb keys. Email and SMS provider keys are set
in each environment's admin panel.

## One-time setup on each server
PHP 8.4 (with intl, redis, gd, bcmath, pdo_mysql, zip), Composer, MySQL 8, Redis, nginx,
rsync, Supervisor running Horizon and Reverb, and a cron entry for `php artisan schedule:run`.
Create `.env` from `.env.example`, then the first deploy installs everything. Add the GitHub
Actions public key to the SSH user's `~/.ssh/authorized_keys`.

Supervisor must run Horizon as the web server user, so the deploy's `horizon:terminate` can
restart it and queued jobs write files with the right owner:

```ini
[program:horizon]
command=php /var/www/scotland-tours/artisan horizon
user=www-data
autostart=true
autorestart=true
stopwaitsecs=3600
stdout_logfile=/var/log/horizon.log
```

Horizon only starts workers for environments listed in `config/horizon.php`
(production, staging, local). A new `APP_ENV` needs an entry there, or jobs queue up unsent.
Run the test suite only with `php artisan config:clear` first: with cached config the tests
would ignore `phpunit.xml` (the TestCase refuses to run in that case).

### Live operations centre (Laravel Reverb)

The operations centre map gets driver positions over WebSockets from Reverb. Generate keys with
`php artisan reverb:install` (or set `REVERB_APP_ID`, `REVERB_APP_KEY`, `REVERB_APP_SECRET`
yourself), set `BROADCAST_CONNECTION=reverb`, `REVERB_HOST=127.0.0.1`, `REVERB_PORT=8080`,
`REVERB_SCHEME=http`, and run it under Supervisor next to Horizon:

```ini
[program:reverb]
command=php /var/www/scotland-tours/artisan reverb:start --host=127.0.0.1 --port=8080
user=www-data
autostart=true
autorestart=true
minfds=10000
stdout_logfile=/var/log/reverb.log
redirect_stderr=true
```

Browsers connect through nginx on the site's own host and port; add inside the `server` block:

```nginx
location ~ ^/(app|apps)/ {
    proxy_http_version 1.1;
    proxy_set_header Host $http_host;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_read_timeout 120s;
    proxy_pass http://127.0.0.1:8080;
}
```

Deploys must restart it (`supervisorctl restart reverb`, or `php artisan reverb:restart`). If
Reverb is down the map still refreshes every 20 seconds. Driver positions are kept in the cache
store (Redis); set `PRESENCE_CACHE_STORE` to use a different store.
