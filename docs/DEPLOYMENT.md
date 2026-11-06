# Environments and deployment

| Branch | Environment | Who merges | Deploys to |
| --- | --- | --- | --- |
| `develop` | development (staging) | developers, after review | the dev server, automatically |
| `main` | production | owner approval | the live server, automatically after approval |

Work happens on feature branches (`feature/...`) opened as pull requests into `develop`.
When dev has been checked, open a pull request from `develop` into `main`.

## How it works
- `.github/workflows/ci.yml` runs domain checks, Pint, Larastan and Pest on every push and PR.
- `.github/workflows/deploy.yml` runs CI, then deploys over SSH using the GitHub Environment
  that matches the branch, and runs `scripts/deploy.sh` on the server.
- Each server has its own `.env` (never in git): its own database, `APP_URL`, Stripe keys
  (test keys on dev, live on production), `PAYMENT_GATEWAY` (`fake` or Stripe test mode on dev).
- Email and SMS provider keys are set separately in each environment's admin panel.
- On dev, `robots.txt` blocks search engines automatically (`APP_ENV` is not `production`).

## One-time setup in GitHub (Settings)
1. **Environments**: create `development` and `production`.
   - Secrets for each: `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_PATH`, `DEPLOY_SSH_KEY` (private key), optional `DEPLOY_PORT`.
   - Variable for each: `APP_URL` (e.g. `https://dev.scotlandtours.example`, `https://scotlandtours.example`).
   - Production: tick **Required reviewers** (you) and limit deployments to the `main` branch.
2. **Branches**: protect `main` and `develop`: require a pull request and the "CI / quality" check; no force pushes.
3. **Default branch**: `develop`, so pull requests target it by default.

## One-time setup on each server
PHP 8.4 (with intl, redis, gd, bcmath, pdo_mysql), Composer, MySQL 8, Redis, nginx (see
`docker/nginx.conf`), Supervisor running `php artisan horizon`, and a cron entry for
`php artisan schedule:run`. Clone the repo into `DEPLOY_PATH`, check out the branch, create
`.env` from `.env.example`, then `composer install`, `php artisan key:generate`,
`php artisan migrate --seed`. Add the deploy key's public half to the server user's
`~/.ssh/authorized_keys` and give the server read access to the repo (a GitHub deploy key).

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
