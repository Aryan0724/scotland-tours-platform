<?php

declare(strict_types=1);

namespace App\Domain\Booking\Actions;

use App\Domain\Booking\Data\BookingData;
use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\PaymentMethod;
use App\Domain\Booking\Enums\PaymentStatus;
use App\Domain\Booking\Events\BookingConfirmed;
use App\Domain\Booking\Events\BookingCreated;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Domain\Booking\Rules\BookingReference;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Customer\Actions\FindOrCreateCustomer;
use App\Domain\Pricing\Engine\FareLine;
use App\Domain\Pricing\Engine\Place;
use App\Domain\Pricing\Engine\Quote;
use App\Domain\Pricing\Engine\ServiceType;
use App\Domain\Pricing\Models\PromoCode;
use App\Models\User;
use App\Settings\BookingSettings;
use Illuminate\Support\Facades\DB;

/**
 * Creates a booking from the website, an app, the booking desk or a partner.
 *
 *  - The fare is worked out by the pricing engine and frozen on the booking.
 *  - Online card bookings stay Pending until the payment provider confirms payment.
 *  - Pay-the-driver and invoice bookings are Confirmed straight away.
 *  - A return journey becomes a second, linked booking paid with the first.
 */
final readonly class CreateBooking
{
    public function __construct(
        private QuoteJourney $quoteJourney,
        private FindOrCreateCustomer $customers,
        private BookingSettings $settings,
    ) {
    }

    public function handle(BookingData $data, ?User $staff = null): Booking
    {
        $journey = $data->journey;
        $this->guardRules($data, $staff);

        ['quote' => $quote, 'pickup' => $pickup, 'dropoff' => $dropoff] = $this->quoteJourney->handle($journey);

        return DB::transaction(function () use ($data, $staff, $journey, $quote, $pickup, $dropoff): Booking {
            $customer = $this->customers->handle($data->customer, $data->existingCustomerId);

            if ($customer->isBlocked() && $staff === null) {
                throw BookingRuleViolation::customerBlocked();
            }

            $immediatelyConfirmed = in_array($data->paymentMethod, [PaymentMethod::PayDriver, PaymentMethod::Invoice], true)
                || ($data->paymentMethod === PaymentMethod::PaymentLink && ! $this->settings->hold_unpaid_bookings_as_pending);

            [$outwardLines, $returnLines] = $this->splitLegs($quote);

            $outward = new Booking([
                'customer_id' => $customer->id,
                'partner_id' => $quote->partnerId,
                'lead_id' => $data->leadId,
                'source' => $data->source,
                'service_type' => $journey->service,
                'payment_method' => $data->paymentMethod,
                'pickup_location_id' => $pickup->locationId,
                'pickup_address' => $this->address($journey->pickup, $pickup),
                'pickup_latitude' => $pickup->latitude,
                'pickup_longitude' => $pickup->longitude,
                'dropoff_location_id' => $dropoff?->locationId,
                'dropoff_address' => $dropoff ? $this->address($journey->dropoff ?? [], $dropoff) : null,
                'dropoff_latitude' => $dropoff?->latitude,
                'dropoff_longitude' => $dropoff?->longitude,
                'pickup_at' => $journey->pickupAt,
                'estimated_minutes' => $quote->outwardLeg?->minutes,
                'estimated_miles' => $quote->outwardLeg?->miles,
                'hours' => $journey->service === ServiceType::Hourly ? $journey->hours : null,
                'flight_number' => $journey->flightNumber,
                'passengers' => $journey->passengers,
                'luggage' => $journey->luggage,
                'lead_passenger_name' => $data->leadPassengerName,
                'lead_passenger_phone' => $data->leadPassengerPhone,
                'vehicle_type_id' => $journey->vehicleTypeId,
                'extras' => $journey->extras,
                'promo_code_id' => $quote->promo->promoId,
                'customer_notes' => $data->customerNotes,
                'internal_notes' => $data->internalNotes,
                'flags' => $data->flags,
                'tracking' => $data->tracking,
                'created_by' => $staff?->id,
            ]);

            $outward->forceFill([
                'reference' => $this->uniqueReference(),
                'status' => $immediatelyConfirmed ? BookingStatus::Confirmed : BookingStatus::Pending,
                'payment_status' => match ($data->paymentMethod) {
                    PaymentMethod::PayDriver => PaymentStatus::PayDriver,
                    PaymentMethod::Invoice => PaymentStatus::Invoice,
                    default => PaymentStatus::Unpaid,
                },
                'quote_snapshot' => $quote->toArray() + ['leg' => 'outward', 'outward_lines' => $outwardLines, 'return_lines' => $returnLines],
                'quoted_total_pence' => $quote->total->pence,
                'total_pence' => $quote->total->pence,
                'tax_pence' => $quote->tax->pence,
            ])->save();

            $outward->statusChanges()->create([
                'to_status' => $outward->status,
                'actor_type' => $staff?->getMorphClass(),
                'actor_id' => $staff?->id,
                'note' => 'Booked via '.$data->source->getLabel(),
            ]);

            if ($journey->returnJourney && $dropoff !== null) {
                $this->createReturnLeg($outward, $data, $pickup, $dropoff, $staff);
            }

            if ($quote->promo->applied && $quote->promo->promoId !== null) {
                $this->recordPromo($quote, $outward);
            }

            DB::afterCommit(function () use ($outward): void {
                event(new BookingCreated($outward));
                if ($outward->status === BookingStatus::Confirmed) {
                    event(new BookingConfirmed($outward));
                }
            });

            return $outward->refresh();
        });
    }

    private function guardRules(BookingData $data, ?User $staff): void
    {
        $journey = $data->journey;

        if ($journey->passengers > $this->settings->maximum_passengers) {
            throw BookingRuleViolation::tooManyPassengers($this->settings->maximum_passengers);
        }

        $vehicle = VehicleType::query()->findOrFail($journey->vehicleTypeId);
        if ($journey->passengers > $vehicle->passengers) {
            throw BookingRuleViolation::vehicleTooSmall($vehicle->name, $vehicle->passengers);
        }

        // Staff on the booking desk may take short-notice jobs; online customers may not.
        $online = in_array($data->source, [BookingSource::Website, BookingSource::App, BookingSource::PartnerLink], true);
        if ($online && $staff === null && $journey->pickupAt->lt(now()->addMinutes($this->settings->minimum_notice_minutes))) {
            throw BookingRuleViolation::tooSoon($this->settings->minimum_notice_minutes);
        }
    }

    private function createReturnLeg(Booking $outward, BookingData $data, Place $pickup, Place $dropoff, ?User $staff): void
    {
        $journey = $data->journey;
        $return = $outward->replicate(['reference', 'status', 'payment_status', 'quote_snapshot', 'quoted_total_pence', 'total_pence', 'tax_pence', 'promo_code_id']);

        $return->fill([
            'return_of_id' => $outward->id,
            'pickup_location_id' => $dropoff->locationId,
            'pickup_address' => $outward->dropoff_address,
            'pickup_latitude' => $dropoff->latitude,
            'pickup_longitude' => $dropoff->longitude,
            'dropoff_location_id' => $pickup->locationId,
            'dropoff_address' => $outward->pickup_address,
            'dropoff_latitude' => $pickup->latitude,
            'dropoff_longitude' => $pickup->longitude,
            'pickup_at' => $journey->returnAt ?? $journey->pickupAt->addDay(),
            'flight_number' => $journey->returnFlightNumber,
            'promo_code_id' => null,
        ]);

        $return->forceFill([
            'reference' => $this->uniqueReference(),
            'status' => $outward->status,
            'payment_status' => PaymentStatus::CoveredByParent,
            'quote_snapshot' => ['leg' => 'return', 'paid_with' => $outward->reference, 'lines' => $outward->quote_snapshot['return_lines'] ?? []],
            'quoted_total_pence' => 0,
            'total_pence' => 0,
            'tax_pence' => 0,
        ])->save();

        $return->statusChanges()->create([
            'to_status' => $return->status,
            'actor_type' => $staff?->getMorphClass(),
            'actor_id' => $staff?->id,
            'note' => "Return journey for {$outward->reference}",
        ]);
    }

    private function recordPromo(Quote $quote, Booking $booking): void
    {
        $discount = 0;
        foreach ($quote->lines as $line) {
            if ($line->type->value === 'promo') {
                $discount += -$line->amount->pence;
            }
        }

        PromoCode::query()->whereKey($quote->promo->promoId)->increment('times_used');
        $booking->promoCode?->redemptions()->create([
            'booking_id' => $booking->id,
            'customer_id' => $booking->customer_id,
            'discount_pence' => $discount,
        ]);
    }

    /** @return array{0: list<array<string, mixed>>, 1: list<array<string, mixed>>} */
    private function splitLegs(Quote $quote): array
    {
        $outward = [];
        $return = [];
        foreach ($quote->lines as $line) {
            /** @var FareLine $line */
            if (str_contains($line->label, '(return)') || $line->type->value === 'return_leg') {
                $return[] = $line->toArray();
            } else {
                $outward[] = $line->toArray();
            }
        }

        return [$outward, $return];
    }

    /** @param array<string, mixed> $input */
    private function address(array $input, Place $place): string
    {
        return trim((string) ($input['address'] ?? '')) !== '' ? (string) $input['address'] : $place->label;
    }

    private function uniqueReference(): string
    {
        do {
            $reference = BookingReference::generate((string) config('scotland.booking_prefix', 'ST'));
        } while (Booking::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }
}
