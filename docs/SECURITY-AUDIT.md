# Security audit — Scotland Tours platform

**Scope:** the Laravel 13 / Filament 5 admin panel and the `/api/v1` backend that serves the
customer and driver apps, at commit `1fa15d0`.
**Method:** static review of the code against two Laravel security-audit checklists
([ECC `laravel-security`](https://github.com/affaan-m/ECC/blob/d2ef2680594f9a17526a6e1a2e18b3d242c5d17b/skills/laravel-security/SKILL.md)
and [`sickn33/laravel-security-audit`](https://www.mdskills.ai/skills/laravel-security-audit)).
No code was run against a live environment, and production is assumed only where noted.

## Summary

The codebase is in good shape. The classic high-severity bugs the checklists look for —
SQL injection, mass-assignment of privilege fields, IDOR, missing webhook signature checks,
unescaped user HTML — are **not present**. What remains is mostly **deployment and
configuration hardening**, plus a few small code tidy-ups. One item (debug mode in
production) is high priority and should be fixed today.

| # | Finding | Severity | Status |
|---|---------|----------|--------|
| 1 | `APP_DEBUG=true` on the production server | High | **Before go-live** (debug wanted in dev) |
| 2 | No security headers (frame, nosniff, referrer, CSP) | Medium | Fixed (CSP still before go-live) |
| 3 | No app-level HTTPS enforcement / HSTS | Medium | **Before go-live** (no dev TLS cert) |
| 4 | Sanctum API tokens never expire | Medium | Fixed |
| 5 | Trusted proxies unset → IP rate-limits and logged IPs are wrong behind Nginx | Medium | **Before go-live** (prod env var) |
| 6 | Session cookie not forced `Secure` | Low–Medium | **Before go-live** (prod env var) |
| 7 | Password reset skips the breach-database check that registration uses | Low | Fixed |
| 8 | No `composer audit` in CI | Low | Fixed |
| 9 | CORS `allowed_methods` omits `PATCH` | Low (functional) | Fixed |
| 10 | `Page` model carried a redundant `$guarded = ['id']` | Informational | Fixed |

**Fixed in this PR (code):** #2 (baseline security-headers middleware — `X-Frame-Options`,
`X-Content-Type-Options`, `Referrer-Policy`, `X-Permitted-Cross-Domain-Policies`; CSP + HSTS
deferred to go-live), #4 (Sanctum tokens now expire — 30-day default via
`SANCTUM_TOKEN_EXPIRATION_MINUTES`), #7 (`->uncompromised()` on password reset), #8
(`composer audit` step in CI), #9 (`PATCH`/`PUT` added to CORS), #10 (removed the dead
`$guarded` — `$fillable` already governed mass assignment).

**Before go-live — production `.env` / infra (not code):**
- **#1** set `APP_DEBUG=false` and `APP_ENV=production`, then `php artisan optimize`.
- **#3** terminate HTTPS everywhere, add `URL::forceScheme('https')` for production, and send
  an HSTS header (and a tuned Content-Security-Policy) from the `SecurityHeaders` middleware.
- **#5** set `TRUSTED_PROXIES` to the reverse-proxy address so rate limits and the audit log see
  real client IPs.
- **#6** set `SESSION_SECURE_COOKIE=true` once the site is HTTPS-only.

The `.env.example` now documents each of these env settings inline.

---

## Findings

### 1. Debug mode enabled in production — **High**

The application defaults are safe (`config/app.php` → `APP_ENV=production`, `APP_DEBUG=false`),
but the production server's `.env` was left with `APP_DEBUG=true` (confirmed earlier when the
Oracle instance was set up).

**Exploit scenario:** any unhandled exception renders Laravel's Ignition/Whoops page, which
exposes stack traces, loaded configuration, and environment variables — including DB
credentials, `APP_KEY`, and Stripe secret keys — to anyone who can trigger an error.

**Fix:** on the server, set `APP_DEBUG=false` and `APP_ENV=production`, then rebuild the config
cache:
```bash
php artisan optimize
```
Verify with `php artisan tinker --execute="echo config('app.debug');"` (should be empty/false).

### 2. No security response headers — **Medium**

No middleware sets `X-Frame-Options`/`frame-ancestors`, `X-Content-Type-Options: nosniff`,
`Referrer-Policy`, or a `Content-Security-Policy`. Filament does not add these by default.

**Exploit scenario:** the admin login and pages can be framed by a third-party site
(clickjacking), and browsers may MIME-sniff responses.

**Fix:** add a small middleware appended to both the `web` and `api` groups in
`bootstrap/app.php`:
```php
// app/Http/Middleware/SecurityHeaders.php
public function handle($request, Closure $next)
{
    $response = $next($request);
    $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
    $response->headers->set('X-Content-Type-Options', 'nosniff');
    $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
    // Add a Content-Security-Policy once the admin/site asset origins are known.
    return $response;
}
```
A CSP is the most effective control but needs tuning against Filament's and the site's assets,
so stage it in report-only mode first.

### 3. No application-level HTTPS enforcement or HSTS — **Medium**

Nothing forces HTTPS in the app (`URL::forceScheme('https')` / a redirect middleware), and no
`Strict-Transport-Security` header is sent. The site currently relies entirely on the reverse
proxy to redirect.

**Exploit scenario:** a proxy misconfiguration, or a direct hit on the app port, serves content
over plain HTTP; without HSTS a browser will happily use it, exposing session cookies and the
manage-token header.

**Fix:** in `AppServiceProvider::boot()`:
```php
if ($this->app->environment('production')) {
    URL::forceScheme('https');
}
```
and add `Strict-Transport-Security: max-age=31536000; includeSubDomains` to the headers
middleware above — **only after** HTTPS is confirmed working everywhere.

### 4. Sanctum tokens never expire — **Medium**

`config/sanctum.php` → `'expiration' => null`. The tokens issued to the customer and driver
apps are valid indefinitely.

**Exploit scenario:** a token captured from a device backup, a shared machine, or a leaked log
stays usable until someone manually revokes it. There is no automatic cut-off.

**Fix:** set a bounded lifetime, e.g. `'expiration' => 60 * 24 * 30` (30 days), and have the
apps re-authenticate when a `401` comes back. Sign-out already deletes the current token
(`AuthController::signOut`), which is good; expiry closes the "device never signs out" case.
If a 30-day re-login is too aggressive for drivers, add a refresh-token flow rather than leaving
tokens eternal.

### 5. Trusted proxies not configured — **Medium**

`bootstrap/app.php` reads `trustProxies(at: env('TRUSTED_PROXIES'))`, which is `null` (trust
none) unless the env var is set. The app runs behind Nginx on the Oracle box.

**Exploit scenario (availability, not breach):** with proxies untrusted, `$request->ip()`
returns the proxy's address (`127.0.0.1`) for every request. All the per-IP rate limiters
(`quotes`, `bookings`, `lookups`, and the per-IP half of `auth`) then share **one** bucket, so
a single abusive client can exhaust the limit for everyone, and the activity log records the
proxy IP instead of the real client.

**Fix:** set `TRUSTED_PROXIES` to the proxy address/CIDR (e.g. `127.0.0.1` for a same-host Nginx,
or the load-balancer range), and confirm `$request->ip()` returns real client IPs.

### 6. Session cookie not forced Secure — **Low–Medium**

`config/session.php` → `'secure' => env('SESSION_SECURE_COOKIE')` defaults to unset. `http_only`
(true) and `same_site` (`lax`) are good.

**Fix:** set `SESSION_SECURE_COOKIE=true` in the production `.env` so the admin session cookie is
never sent over plain HTTP.

### 7. Password reset skips the breach check — **Low**

Registration uses `Password::min(10)->letters()->numbers()->uncompromised()`
(`RegisterRequest`), but the reset path (`AuthController` ~line 155) uses
`Password::min(10)->letters()->numbers()` — no `->uncompromised()`.

**Fix:** add `->uncompromised()` to the reset rule so a reset can't set a known-breached
password that registration would have rejected.

### 8. No dependency vulnerability scan in CI — **Low**

The GitHub Actions workflows run Pint, Larastan and Pest, but not `composer audit`, so a
known-CVE dependency wouldn't be flagged.

**Fix:** add a step to `ci.yml`:
```yaml
- name: Audit dependencies
  run: composer audit --no-interaction
```

### 9. CORS omits PATCH — **Low (functional)**

`config/cors.php` → `allowed_methods` is `['GET','POST','DELETE','OPTIONS']`. The API uses
`PATCH` (`me`, booking changes, ticket updates). The Flutter apps use a native HTTP client and
aren't subject to CORS, so this bites only a browser-based client of the API.

**Fix:** add `PATCH` (and `PUT` if used) to `allowed_methods`.

### 10. `Page` model carried a redundant `$guarded = ['id']` — **Informational**

`Content\Models\Page` declared **both** an explicit `$fillable` allowlist and `$guarded = ['id']`.
Laravel uses `$fillable` whenever it is non-empty, so the `$guarded` line was dead and
misleading — mass assignment was already constrained to the allowlist.

**Fix (done):** removed the redundant `$guarded` line.

---

## What's already solid (verified, not assumed)

- **No SQL injection.** Every `whereRaw`/`orderByRaw`/`DB::raw` use is either a static
  expression or parameterised with bindings (`PlaceSearch`, `HoldOverduePartners`,
  `BookingReport`, `Dispatch`).
- **No mass-assignment of privileges.** Models use `$fillable` allowlists; `Booking` uses a
  `$guarded` list that explicitly protects `status`, `payment_status`, the money fields and the
  fare-override fields. `User` casts `password` to `hashed` and hides it; roles are assigned via
  Spatie, not mass-assigned.
- **No IDOR on bookings.** `BookingController::authorised()` requires either the signed-in
  customer to own the booking or a valid `X-Manage-Token` — an HMAC of reference + email keyed
  on `APP_KEY`, compared with `hash_equals()` — and returns `404` (not `403`) so existence
  doesn't leak. Driver and customer endpoints scope every query by `driver_id`/`customer_id`.
- **Super-admin bypass is narrow.** `Gate::before` grants SuperAdmin only when active, and
  deliberately defers `forceDelete`, user `delete`/`deactivate`, and record-state-dependent
  checks back to the policies.
- **Stripe webhook verifies its signature** and returns `400` on mismatch, so payment events
  can't be spoofed.
- **Strong auth controls:** registration enforces 10-char passwords with a breach check; login
  is throttled per-IP **and** per-email (10/min each); every API group has a tailored rate
  limiter; logout deletes the current token.
- **Sensitive files are private.** Driver/vehicle compliance documents use
  `->useDisk('local')` (private); only marketing photos use the public disk.
- **Output is escaped.** Blade uses `{{ }}`; the few `{!! !!}` sites render either
  Filament-sanitised rich text or `e()`-escaped values.
- **Secrets hygiene:** `.env` is git-ignored and untracked; `.env.example` ships empty
  placeholders only.
- **CORS** origins are env-driven (no wildcard) with credentials disabled.

## Suggested order of work

1. **Today:** #1 (debug off in prod) — it's the only finding that exposes secrets.
2. **This week:** #5 (trusted proxies — restores rate limiting), #2 + #3 (headers + HTTPS/HSTS
   together), #6 (secure cookie).
3. **Backlog:** #4 (token expiry/refresh), #7, #8, #9, #10.
