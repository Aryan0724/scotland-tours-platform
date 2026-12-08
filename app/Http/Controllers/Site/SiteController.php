<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\TransferRoute;
use App\Domain\Partner\Enums\PartnerStatus;
use App\Domain\Partner\Models\Partner;
use App\Http\Controllers\Controller;
use App\Settings\BookingSettings;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Fixed website pages. The booking and manage pages run in the browser against the API. */
final class SiteController extends Controller
{
    /** Coordinates for partner estates that are not separate rows in the `locations` table. */
    private const PARTNER_ESTATES = [
        'cameron house, loch lomond' => ['latitude' => 56.0056, 'longitude' => -4.6064],
        'the fife arms, braemar' => ['latitude' => 57.0063, 'longitude' => -3.3982],
        'inverlochy castle, fort william' => ['latitude' => 56.8350, 'longitude' => -5.0695],
        'waldorf astoria caledonian, edinburgh' => ['latitude' => 55.9499, 'longitude' => -3.2072],
        'prestonfield house, edinburgh' => ['latitude' => 55.9369, 'longitude' => -3.1636],
    ];

    public function book(Request $request, BookingSettings $settings): View
    {
        $rawMode = $request->query('mode');
        $mode = match ($rawMode) {
            'hourly', 'tour' => 'hourly',
            'transfer', 'p2p' => 'transfer',
            default => null,
        };

        $prefill = array_filter([
            'mode' => $mode,
            'from' => $request->string('from')->limit(160)->toString() ?: null,
            'to' => $request->string('to')->limit(160)->toString() ?: null,
            'when' => $request->string('when')->limit(20)->toString() ?: null,
            'flight' => $request->string('flight')->limit(12)->toString() ?: null,
            'pax' => $request->integer('pax') ?: null,
            'bags' => $request->has('bags') ? $request->integer('bags') : null,
            'return' => $request->boolean('return') ?: null,
            'hours' => $request->integer('hours') ?: ($rawMode === 'tour' ? 8 : null),
        ], fn ($v) => $v !== null);

        // "Book this route" links pass the route; fill both ends from it.
        if ($route = TransferRoute::query()->with(['pickupLocation', 'dropoffLocation', 'pickupZone', 'dropoffZone'])->find($request->integer('route'))) {
            $prefill['from'] ??= $route->pickupLabel();
            $prefill['to'] ??= $route->dropoffLabel();
            $prefill['from_location_id'] = $route->pickup_location_id;
            $prefill['to_location_id'] = $route->dropoff_location_id;
            if (! $route->pickup_location_id && $route->pickupZone) {
                $prefill['from_lat'] = $route->pickupZone->latitude;
                $prefill['from_lng'] = $route->pickupZone->longitude;
            }
            if (! $route->dropoff_location_id && $route->dropoffZone) {
                $prefill['to_lat'] = $route->dropoffZone->latitude;
                $prefill['to_lng'] = $route->dropoffZone->longitude;
            }
        }

        $partner = $request->filled('partner')
            ? Partner::query()->where('booking_slug', $request->string('partner'))->where('status', PartnerStatus::Active)->with('pickupLocation')->first()
            : null;
        if ($partner?->pickupLocation) {
            $prefill['from'] ??= $partner->pickupLocation->name;
            $prefill['from_location_id'] ??= $partner->pickup_location_id;
        }

        // Resolve named pickup/dropoff locations or partner estates so links always prefill cleanly.
        if (isset($prefill['from']) && empty($prefill['from_location_id']) && ! isset($prefill['from_lat'])) {
            $fromLoc = Location::query()->where('is_active', true)->whereRaw('LOWER(name) = ?', [mb_strtolower((string) $prefill['from'])])->first();
            if ($fromLoc !== null) {
                $prefill['from'] = $fromLoc->name;
                $prefill['from_location_id'] = $fromLoc->id;
            }
        }
        if (isset($prefill['to']) && empty($prefill['to_location_id']) && ! isset($prefill['to_lat'])) {
            $toKey = mb_strtolower((string) $prefill['to']);
            $toLoc = Location::query()->where('is_active', true)->whereRaw('LOWER(name) = ?', [$toKey])->first();
            if ($toLoc !== null) {
                $prefill['to'] = $toLoc->name;
                $prefill['to_location_id'] = $toLoc->id;
            } elseif (isset(self::PARTNER_ESTATES[$toKey])) {
                $prefill['to_lat'] = self::PARTNER_ESTATES[$toKey]['latitude'];
                $prefill['to_lng'] = self::PARTNER_ESTATES[$toKey]['longitude'];
            }
        }

        return view('site.book', [
            'prefill' => $prefill,
            'partner' => $partner ? ['slug' => $partner->booking_slug, 'name' => $partner->company_name] : null,
            'maxPassengers' => $settings->maximum_passengers,
            'customer' => $request->user()?->only(['name', 'email', 'phone']),
        ]);
    }

    /** Stripe sends the customer back here; the page polls until the webhook has confirmed. */
    public function confirmed(Request $request): View
    {
        return view('site.confirmed', ['reference' => $request->string('ref')->limit(20)->toString()]);
    }

    public function manage(Request $request): View
    {
        return view('site.manage', ['reference' => $request->string('ref')->limit(20)->toString()]);
    }

    public function enquiry(Request $request): View
    {
        return view('site.enquiry', [
            'service' => $request->string('service')->limit(20)->toString() ?: null,
            'subject' => $request->string('subject')->limit(120)->toString() ?: null,
        ]);
    }
}
