# Architecture

## Layout

```
app/
  Domain/                 business logic, grouped by area
    Pricing/Engine/       pure PHP pricing engine: no Laravel, fully unit tested
    Pricing/Infrastructure/  Eloquent rate book, Google distances, cache versioning
    Booking/              status machine, actions, rules (cancellation, dispatch), events, reports
    Payments/             gateway contract, Stripe and fake gateways, payment recording
    Partner/              commission rules, monthly statements and PDFs
    Crm/                  leads, pipeline moves, quotations
    Customer/ Fleet/ Catalog/ Content/ Messaging/
  Filament/               admin panel: resources, pages (Dispatch, Price calculator, Reports),
                          settings cluster, dashboard widgets
  Http/                   API controllers, form requests and JSON resources (v1)
  Policies/               one per model; permissions come from Support/Auth/Permission
  Settings/               business rules staff edit in the panel
  Support/                audit trait, roles and permissions catalogue, API manage tokens
tests/
  Fixtures/               pricing and booking-rule scenarios shared by Pest and tools/verify-domain.php
  Unit/  Feature/
```

**Rule of thumb:** Filament pages and API controllers are thin. Anything that changes a
booking, a payment or a lead goes through an Action class in `app/Domain/*/Actions`, so the
website, the apps and the admin panel always follow the same rules.

## Pricing

`PricingEngine` turns a `QuoteRequest` into a `Quote` with itemised lines. Amounts are
integer pence and percentages are basis points (10% = 1000); there are no floats in money.

Order of calculation:

1. Base fare: route fixed fare (or the partner's own fixed fare); otherwise distance × rate
   plus starting fee, topped up to the minimum fare; or hourly with a full-day rate.
2. Surcharges: of the non-stackable ones only the largest applies; stackable ones are added.
3. Return leg: a set return price, or the reversed leg at a discount with its own surcharges.
4. Extras (per leg or once, airport-only, free at airport) and extra stops.
5. Partner discount, only when no partner fixed fare was used.
6. Promo code, with a reason shown when it doesn't apply.
7. VAT, included or added, per Settings.

The engine reads prices through the `RateBook` interface. `EloquentRateBook` serves it from
the database, cached under a version number that any pricing change bumps, so new prices are
live at once. The quote is frozen on the booking (`quote_snapshot`); later price changes never
alter existing bookings.

## Bookings

Statuses: Pending → Confirmed → Assigned → Accepted → On the way → Arrived → In progress →
Completed, plus Cancelled and Refunded. Allowed moves live in `BookingStatus::allowedNext()`;
drivers are limited further by `driverMayMoveTo()`. Every move goes through
`TransitionBooking`, which locks the row, writes the status history and fires events.

- Card bookings stay **Pending** until Stripe's webhook confirms payment. Pay-the-driver and
  invoice bookings are confirmed at once. Unpaid bookings are released after a while.
- A **return journey** is a second booking linked by `return_of_id`, priced at zero and marked
  "covered by parent", so each leg can have its own driver.
- **Changes** by customers are requests, priced when made and approved by staff.
- **Assigning a driver** runs `DispatchCheck`: blocking problems (expired licence, car too
  small, driver suspended) and warnings (clash within the buffer, outside shift, documents
  expiring within 30 days).

## Messages

Events (`BookingConfirmed`, `DriverAssigned`, ...) are handled by `BookingMessages`, which
sends `TemplatedNotification`s. Wording lives in `message_templates`, edited in the panel,
with `{{placeholders}}` filled by `TemplateRenderer`. All notifications are queued and sent
after the database commit. `MessageCatalogue` lists every message key.

## Security

- Staff sign in to `/admin` only; app users get Sanctum tokens with a `driver` or `customer`
  ability. Guests manage bookings with an HMAC token from reference + email.
- Permissions follow the admin guide's access table (`Role::defaultPermissions()`), editable
  per role. Super Admin bypasses checks except hard denies (deleting staff, force deletes).
  Only a Super Admin can grant Super Admin.
- Staff are deactivated, never deleted. Sign-ins, failed sign-ins, exports, role changes and
  record changes are in the activity log. Two-step sign-in (authenticator app) is available.
- Partner rates and commission are hidden from staff without "manage partner terms".
- Driver documents are stored on a private disk. Stripe webhooks are signature-checked.
- Every API route is rate limited; CORS is limited to the website's origins.

## Scheduled jobs (`routes/console.php`)

| Command | When | What |
| --- | --- | --- |
| `bookings:reminders` | every 15 min | trip reminders to customers |
| `bookings:release-abandoned` | hourly | cancel unpaid pending bookings, release promo uses |
| `fleet:document-reminders` | daily 08:00 | 30 and 7 day expiry reminders |
| `partners:hold-overdue` | daily 07:30 | pause bookings for overdue invoices |
| `partners:statements` | statement day | draft statements for last month |

## Not in Phase 1

Automatic dispatch, live GPS tracking, driver payouts, the partner self-service portal,
customer self sign-up in the app (needs email verification), and deposits (settings exist;
online bookings are paid in full today).
