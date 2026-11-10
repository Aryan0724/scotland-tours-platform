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

## Website and content

The public website lives in this app. Fixed pages (`/book`, `/manage`, `/enquiry`,
`/account`) are Blade views whose scripts (`public/site/site.js`) call the API. Every other
page, the home page included, is made in **Admin › Website › Pages** with the Filament
Fabricator page builder:

- **Page type** = a Fabricator layout (`app/Filament/Fabricator/Layouts`, views in
  `resources/views/components/site/layouts`): home, section, airport, city, route, tour,
  service, hotel partner, article, standard. The design of each type is fixed.
- **Blocks** = content sections staff add and reorder (`app/Filament/Fabricator/PageBlocks`,
  views in `resources/views/components/site/blocks`): hero with booking form, promises,
  popular routes, tours, occasions, fleet, reviews, picture and text, steps, FAQs, call to
  action, text, fares table, key facts, enquiry form, tour facts.
- **Sections** = parent pages. A page's parent decides its URL (`/airports/edinburgh-airport`)
  and section pages list their children automatically.
- Linked records fill content: a route page shows live fares, an airport page its meeting
  point and fares, a partner page a booking form credited to the partner.
- **Drafts** are visible only to staff with "manage website content" (`EnsurePageIsPublished`).
- **SEO**: per-page title, description and robots (ralphjsmit/laravel-seo and its Filament
  fields), with fallbacks to the page title and summary, Open Graph tags, FAQ and breadcrumb
  structured data, `sitemap.xml` (spatie/laravel-sitemap, rebuilt on every change) and `robots.txt`.
- **Menus**: header and three footer menus in Admin › Website › Menus (datlechin/filament-menu-builder).
- Design tokens and rules: `docs/DESIGN.md`. CSS: `public/site/site.css` (the agreed design)
  plus `public/site/live.css` (additions). Pictures fall back to drawn landscapes (`scenes.js`)
  until real photos are uploaded.

## Accounts and verification

Customers sign up with email and an optional mobile number (country picker plus number,
validated with propaganistas/laravel-phone, stored as E.164). A one-time code goes by email,
and by SMS if a number was given (`app/Domain/Auth`). Bookings made earlier with the same
email are linked only after the email is verified. The website uses sessions; the apps use
Sanctum tokens. Staff never sign in on the website and customers never reach `/admin`.

**Providers are chosen in the admin panel** (Settings › Email and SMS providers): SMTP,
Postmark or Mailgun for email; Twilio or Vonage for SMS; or "log" for testing. Keys are
stored encrypted (spatie/laravel-settings), never shown again, and applied at runtime
(`MailConfigurator`, `SmsManager`), including in queue workers, so switching provider needs
no deploy. There are test buttons for both. All automatic SMS go through the same
`SmsChannel`, which records each send in the message log.

## Messages

Events (`BookingConfirmed`, `DriverAssigned`, ...) are handled by `BookingMessages`, which
sends `TemplatedNotification`s. Wording lives in `message_templates`, edited in the panel,
with `{{placeholders}}` filled by `TemplateRenderer`. All notifications are queued and sent
after the database commit. `MessageCatalogue` lists every message key.

## Chats and tickets (`app/Domain/Helpdesk`)

- **Chats** use musonza/chat for conversations, participants, messages and read receipts.
  Each conversation is wrapped in a `ChatThread`: a **trip chat** (customer and driver of
  one booking) or a **support chat** (a customer or a driver with the office, optionally
  about a booking). Customers and drivers take part as themselves, so a guest with a manage
  token can chat too; staff join the conversation the first time they write.
- `SendChatMessage` holds the rules. Trip chats are open from driver acceptance until a
  few hours after drop-off (`TripChatWindow`). Access always follows the booking, so a
  driver taken off a job loses the chat at once. A support chat waits for the office until
  staff reply. An unread message is followed by a text (`RemindUnreadChat`).
- New messages go out over Reverb (`ChatMessageSent`) on `helpdesk.thread.{id}` and
  `helpdesk.inbox`. Admin › Chats lists them (waiting for us, mine, trip chats) and refreshes
  every 5 seconds.
- **Tickets** use coderflex/laravel-ticket (open, closed, archived; resolved; priority;
  assignment), stored in `helpdesk_*` tables. They are linked to the customer, driver,
  booking and chat they came from. Raised in the apps, from a chat, or by staff. Replies are
  emailed; internal notes stay in Admin › Tickets. Every change is in the activity log.
- Permissions: see chats and tickets, reply and add notes, assign, close and reopen.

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
and deposits (settings exist;
online bookings are paid in full today).
