# API v1

Base URL: `https://<admin-domain>/api/v1`. JSON in and out. Send `Accept: application/json`.
Times are ISO 8601 in UK time. Money is always integer pence with a `formatted` string.
Validation errors return `422` with `errors` per field.

## Website and customer app (no sign-in)

### `GET /catalogue`
Cars, extras, known places (airports, stations, hotels), payment methods, business details,
tracking IDs and the announcement bar. Cache it for a few minutes.

### `POST /quotes`
```json
{
  "service": "transfer",                       // or "hourly" (then "hours": 4, no dropoff)
  "pickup":  { "location_id": 1 },             // a known place, or an address with lat/lng:
  "dropoff": { "address": "12 Royal Terrace, Edinburgh", "postcode": "EH7 5AB", "latitude": 55.9571, "longitude": -3.1784 },
  "pickup_at": "2026-12-01T14:30:00+00:00",
  "passengers": 2, "luggage": 2,
  "vehicle_type_id": null,                     // omit for a price per car, cheapest first
  "return_journey": false, "return_at": null,
  "extras": { "child_seat": 1 },
  "extra_stops": 0,
  "promo_code": "WELCOME10",
  "partner": "the-balmoral-ab12"               // booking-link slug from ?partner=, if present
}
```
Returns `{ "quotes": [ { vehicle_type, total, tax, lines[], free_waiting_minutes, promo{applied,message} } ] }`.

### `POST /bookings`
The quote body plus a chosen `vehicle_type_id`, and:
```json
{
  "customer": { "name": "Sarah Mitchell", "email": "sarah@example.com", "phone": "+44 7700 900201" },
  "lead_passenger_name": null, "lead_passenger_phone": null,
  "flight_number": "BA1442",
  "notes": "Two large cases and a golf bag",
  "payment_method": "card",                    // or "pay_driver" if enabled
  "tracking": { "gclid": "...", "utm_source": "google" },
  "accept_terms": true
}
```
`201` returns `booking`, `manage_token` and, for card, `payment.client_secret`. Confirm the
card with Stripe.js (`stripe.confirmPayment`). The booking becomes **confirmed** when Stripe's
webhook arrives, not when the browser says so; poll `GET /bookings/{reference}` on the
thank-you page. The price is recalculated on the server; never send a price.

### Manage my booking
| Call | Notes |
| --- | --- |
| `POST /bookings/lookup` `{reference, email}` | returns `booking` and `manage_token`; `404` if either is wrong |
| `GET /bookings/{reference}` | header `X-Manage-Token` |
| `GET /bookings/{reference}/cancellation` | refund the customer would get now, with a summary |
| `POST /bookings/{reference}/cancel` `{reason?}` | cancels and applies the refund policy |
| `POST /bookings/{reference}/change-requests` | any of `pickup_at, pickup, dropoff, passengers, luggage, vehicle_type_id, flight_number, extras, customer_notes`; `202` with the new price; staff approve |

Driver name, phone and car appear on the booking once the driver has accepted.

### Places
`GET /places?q=balmoral`: suggestions for pick-up and drop-off. Known places come first
(airports, stations, hotels), then addresses (Google Geocoding if a key is set, otherwise UK
postcodes via postcodes.io). Send a suggestion back as `{"location_id": 3}` or
`{"address": ..., "postcode": ..., "latitude": ..., "longitude": ...}`.

### Content and enquiries
`GET /pages`, `GET /pages/{path}` (e.g. `airports/edinburgh-airport`: page blocks, FAQs and fares),
`GET /reviews?limit=12`, `GET /legal/{terms|privacy|cookies}`.
`POST /leads` `{name, email|phone, service?, travel_date?, passengers?, message, campaign?, tracking?}`.
Include an empty hidden field named `website`; bots that fill it are rejected.

## Accounts

The website uses the visitor's session for these (same domain, CSRF-protected). The apps use
bearer tokens. All are rate limited per IP and per email address.

| Call | Notes |
| --- | --- |
| `POST /auth/register` `{name, email, password, password_confirmation, phone_country?, phone?, accept_terms}` | `phone_country` is the ISO code (GB, US...); the number is stored as E.164. Sends a code by email, and by SMS if a phone is given. |
| `POST /auth/verify` `{email, channel: email\|phone, code, device_name?}` | Verifying the email links earlier bookings made with that email, and returns a token when `device_name` is sent. |
| `POST /auth/resend` `{email, channel}` | `429` with `retry_after` if asked again too soon. |
| `POST /auth/token` `{email, password, device_name}` | Customers must have verified their email (`403` with `verification_required: "email"` otherwise). Drivers sign in with accounts made by the office. |
| `POST /auth/password/forgot` `{email}` then `POST /auth/password/reset` `{email, code, password, password_confirmation}` | Same answer whether or not the email has an account. Resetting signs out every device. |
| `GET /me`, `PATCH /me` `{name?, phone_country?, phone?}` | A new number is sent a new code. |
| `DELETE /auth/token` | Sign out this device. |

Codes: 6 digits, valid 10 minutes, 5 wrong tries, 60 seconds between new codes (all changeable
in Admin › Settings › Email and SMS providers). Only a hash of each code is stored.

Send `Authorization: Bearer <token>`. Tokens last 90 days.

**Customer** (`customer` ability): `GET /me/bookings?when=upcoming|past`.

**Driver** (`driver` ability):

| Call | |
| --- | --- |
| `GET /driver/jobs` | assigned and active jobs, soonest first, with `next_statuses` |
| `GET /driver/jobs/history` | completed jobs, paged |
| `POST /driver/jobs/{id}/accept` | Assigned → Accepted |
| `POST /driver/jobs/{id}/decline` `{reason?}` | back to the office for another driver |
| `POST /driver/jobs/{id}/status` `{status}` | `on_the_way`, `arrived`, `in_progress`, `completed`, in that order |
| `POST /driver/location` `{latitude, longitude, heading?, speed?, accuracy?, availability?}` | send every 5 to 10 seconds while the app is open. `speed` in m/s, `accuracy` in metres, `availability` is `available`, `break` or `offline` (kept until changed). Returns the driver's `state` and current `job`. Shown live in Admin › Operations centre. |
| `GET /driver/earnings` | `balance_pence` (approved credits minus debits; negative means the driver owes the company), `awaiting_approval_pence`, and the last 100 ledger `entries` |

`collect_pence` is the amount to take from the passenger on pay-the-driver jobs. A move out of
order returns `409`.
Completing a pay-the-driver job records `collect_pence` as paid, collected by that driver
(a payment with provider `driver`), so the booking shows as paid for the customer and the office.
It also puts the driver's pay for the trip on their ledger, awaiting approval, and takes the
collected fare off their balance.

## Chats and tickets

Chats are text only. Each message is at most 2,000 characters. Names are first names only; no
phone numbers or emails are ever included. Messages come oldest first, 50 at a time: send
`?before=<message id>` for older ones (`has_more` says whether there are). `mine` is true for
the caller's own messages; `from` is `customer`, `driver` or `staff`.

**Trip chat** between a booking's customer and its driver. It opens when the driver accepts
the job and closes 6 hours after drop-off (`TRIP_CHAT_HOURS_AFTER`). Outside that, `can_reply`
is false with a `closed_reason`, and sending returns `409`. The office can read every trip chat
and write in it at any time. A driver taken off the job loses the chat at once.

| Who | Call | |
| --- | --- | --- |
| Customer (app token, or `X-Manage-Token` without an account) | `GET /bookings/{reference}/chat` | `{thread, messages, has_more}` |
| | `POST /bookings/{reference}/chat/messages` `{body}` | `201 {message}` |
| | `POST /bookings/{reference}/chat/read` | marks everything read |
| Driver (`driver` ability) | `GET /driver/jobs/{id}/chat`, `POST .../chat/messages`, `POST .../chat/read` | the same, for the driver's own job |

**Chats with the office** and **tickets** need an account (`customer` or `driver` ability):

| Call | |
| --- | --- |
| `GET /me/chats` | the caller's trip chats and chats with the office, newest first, each with `unread` |
| `POST /me/chats` `{body, booking_reference?}` | starts a chat with the office (or adds to the open one about the same booking): `201 {thread, messages}` |
| `GET /me/chats/{id}`, `POST /me/chats/{id}/messages` `{body}`, `POST /me/chats/{id}/read` | read and reply; writing to a closed chat with the office reopens it |
| `GET /me/tickets/categories` | `[{slug, name}]` for "What is this about?" |
| `POST /me/tickets` `{category, title, description, booking_reference?, chat_id?}` | reports an issue: `201 {ticket}` with a reference like `TK-26-K7M4Q`; the customer gets an email |
| `GET /me/tickets`, `GET /me/tickets/{reference}` | the caller's tickets with replies; internal notes are never included |
| `POST /me/tickets/{reference}/messages` `{body}` | replies; a reply to a closed ticket reopens it, unless the office closed it for replies (`409`) |

A ticket's `status.label` is "Waiting for us", "Waiting for you", "Resolved" or "Closed".
Customers never see tickets a driver raised, and drivers never see tickets about them.

**Live updates (Reverb).** Authorise private channels with the app token at
`POST /broadcasting/auth` (under `/api/v1`). Listen on `private-helpdesk.thread.{id}` for
`chat.message` events: `{thread_id, kind, booking_reference, message: {id, body, from,
from_name, sent_at}}`. When an event arrives, fetch the chat again. A message nobody has read
after 10 minutes is followed by a text to the customer or driver (`CHAT_UNREAD_SMS_AFTER`).

## Webhooks

`POST /webhooks/stripe`: signature-checked with `STRIPE_WEBHOOK_SECRET`. Safe to retry.

## Rate limits

Quotes and content: 30 a minute per IP (`API_QUOTE_RATE_LIMIT`). Bookings, enquiries and
sign-in: 10 a minute. Lookups and manage calls: 10 a minute. Driver app: 120 a minute per user. Chats and
tickets: 60 a minute per account (per IP for guests).
