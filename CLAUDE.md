# Scotland Tours platform: guidance for coding agents

Laravel 13 + Filament 5 booking platform for a Scottish transfers and tours company.
Read `docs/ARCHITECTURE.md` first; API contract is in `docs/API.md`.

## Skills in this repo
- `.claude/skills/laravel-best-practices`: Laravel conventions and performance rules.
- `.claude/skills/laravel-patterns`: architecture patterns (actions, services, events).
Load the relevant one before larger changes.

## Rules
- Money is integer pence; percentages are basis points. Never use floats for money.
- Business logic lives in `app/Domain/*/Actions` and pure rule classes. Filament pages and
  API controllers call actions; they never write booking, payment or lead state directly.
- Booking status changes only through `TransitionBooking`; allowed moves are in `BookingStatus`.
- New permission: add a constant to `Support/Auth/Permission`, give it a group and label, add it
  to `Role::defaultPermissions()`, and check it in a policy. Re-run `RolesAndPermissionsSeeder`.
- New automatic message: add its key to `Messaging/Support/MessageCatalogue` and default wording to
  `MessageTemplateSeeder`.
- Pricing changes need a scenario in `tests/Fixtures/pricing-scenarios.php`; run
  `php tools/verify-domain.php` (works without Composer) and `vendor/bin/pest`.
- Models are strict outside production (no lazy loading, no silently discarded attributes):
  eager-load relations in tables and resources.
- `declare(strict_types=1);` in every PHP file. Pint (laravel preset) and Larastan level 6 must pass.
- Website pages are page-builder content: a new page type = a Fabricator layout class plus its
  view in `components/site/layouts`; a new section type = a PageBlock class plus its view in
  `components/site/blocks`. Follow `docs/DESIGN.md` (no gradients, no icon-card grids, light only).
- Never seed or show invented reviews, prices or ratings on the website.
- Email/SMS provider keys live in IntegrationSettings (encrypted); send SMS via the `SmsChannel`
  or `SmsManager`, never a provider SDK directly.
- Plain British English in the UI: short labels, no jargon, sentence case.
