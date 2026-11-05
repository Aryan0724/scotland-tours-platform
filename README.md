# Scotland Tours platform

The booking and operations platform for Scotland Tours: airport transfers, chauffeur
hire and private tours. One Laravel application provides:

- **Admin panel** at `/admin` (Filament 5) for the office team: bookings, dispatch, drivers
  and vehicles, customers, hotel partners, CRM, pricing, website content, reports and settings.
- **Public API** at `/api/v1` for the website and the customer app: quotes, booking, card
  payment, manage my booking, enquiries and page content.
- **Driver API** at `/api/v1/driver` for the driver app: jobs, accept or decline, trip status.
- **Public website** in the same app, built from the agreed design (`docs/DESIGN.md`). Pages are
  made in Admin › Website › Pages from blocks; booking, manage-my-booking and customer accounts
  (sign-up with email or SMS codes) run on the API.

Scope is **Phase 1 of the admin guide**. Automatic dispatch, live GPS tracking, driver
payouts and the partner self-service portal are later phases (see `docs/ARCHITECTURE.md`).

## Stack

| Part | Choice |
| --- | --- |
| Framework | Laravel 13, PHP 8.4 |
| Admin panel | Filament 5 (Livewire 4) |
| Roles and permissions | spatie/laravel-permission |
| Audit log | spatie/laravel-activitylog |
| Settings | spatie/laravel-settings (edited in the panel) |
| Documents and photos | spatie/laravel-medialibrary |
| Statement PDFs | spatie/laravel-pdf with DomPDF |
| API auth | Laravel Sanctum tokens (apps); manage tokens (guests) |
| Payments | Stripe PaymentIntents and Checkout links |
| Website pages | z3d0x/filament-fabricator (page builder with preview) |
| SEO | ralphjsmit/laravel-seo + laravel-filament-seo, spatie/laravel-sitemap |
| Menus | datlechin/filament-menu-builder |
| Phone numbers | propaganistas/laravel-phone (libphonenumber) |
| Email and SMS | SMTP, Postmark, Mailgun / Twilio, Vonage, chosen and keyed in the admin panel |
| Queues | Redis plus Laravel Horizon |
| Tests | Pest; Larastan; Pint |

## Getting started

```bash
cp .env.example .env            # then fill in the database and OWNER_EMAIL
composer install
php artisan key:generate
php artisan migrate --seed      # roles, owner account, catalogue, templates (+ demo data outside production)
php artisan filament:assets
php artisan storage:link        # uploaded page photos
php artisan serve               # website at http://localhost:8000, admin at /admin
php artisan horizon             # queue workers (emails, SMS, PDFs)
php artisan schedule:work       # reminders, statements, clean-up
```

Or with Docker: `docker compose up -d`, then run the `php artisan` steps inside the `app`
container. Mailpit shows outgoing email at http://localhost:8025.

**Demo accounts** (local only, password `password`): `ops@example.com` (Operations Manager),
`agent@example.com` (Booking Agent), `sales@example.com` (Sales Executive),
`support@example.com` (Support Staff), and drivers such as `morag.campbell@drivers.example.com`.

## Checks

```bash
composer verify-domain   # pricing engine and booking rules, no framework needed (44 checks)
vendor/bin/pest          # unit and feature tests
vendor/bin/phpstan analyse
vendor/bin/pint --test
```

GitHub Actions runs all four on every pull request (`.github/workflows/ci.yml`).

## Going live checklist

1. `APP_ENV=production`, `APP_DEBUG=false`, HTTPS only, `SESSION_SECURE_COOKIE=true`.
2. MySQL 8 or PostgreSQL, Redis, and S3 (or similar) for `FILESYSTEM_DISK`. Driver documents are private files.
3. `PAYMENT_GATEWAY=stripe` with live keys. Add the webhook `https://<admin-domain>/api/v1/webhooks/stripe`
   for `payment_intent.succeeded`, `payment_intent.payment_failed` and `charge.refunded`.
4. `API_ALLOWED_ORIGINS` set to the website's domain only; `TRUSTED_PROXIES` set if behind a load balancer.
5. Email and SMS providers and keys in Admin › Settings › Email and SMS providers (use the test
   buttons); review every template in Admin › Messages.
6. Business details, VAT and PHV operator licence in Admin › Settings; replace the starter
   wording, photos and legal pages in Admin › Website › Pages; publish only real reviews.
7. Run Horizon under Supervisor and one cron entry: `* * * * * php artisan schedule:run`.
8. Every staff member sets up two-step sign-in from their profile.
   PHP needs the `intl` extension (country names in the phone picker).
9. Back up the database daily and test a restore.

More: `docs/ARCHITECTURE.md` (how it fits together) and `docs/API.md` (endpoints for the
website and app developers).
