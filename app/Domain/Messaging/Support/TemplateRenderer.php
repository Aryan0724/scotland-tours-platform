<?php

declare(strict_types=1);

namespace App\Domain\Messaging\Support;

use App\Domain\Booking\Models\Booking;
use App\Domain\Pricing\Engine\Money;
use App\Settings\BusinessSettings;
use Illuminate\Database\Eloquent\Model;

/**
 * Fills message templates written by staff, such as
 * "Hi {{customer_name}}, your driver {{driver_name}} is on the way."
 * Unknown placeholders are left empty rather than shown to customers.
 */
final readonly class TemplateRenderer
{
    public const PLACEHOLDERS = [
        'customer_name', 'reference', 'pickup_at', 'pickup_date', 'pickup_time', 'pickup', 'dropoff', 'vehicle',
        'passengers', 'flight', 'total', 'balance', 'refund_amount', 'driver_name', 'driver_phone', 'vehicle_description',
        'vehicle_plate', 'manage_url', 'payment_url', 'review_url', 'business_name', 'business_phone', 'free_waiting_minutes',
        'document', 'expires_on', 'chat_from', 'ticket_reference', 'ticket_title', 'ticket_reply',
    ];

    public function __construct(private BusinessSettings $business) {}

    /** @param array<string, scalar|null> $context */
    public function render(string $template, array $context): string
    {
        return (string) preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', static fn (array $m): string => (string) ($context[$m[1]] ?? ''), $template);
    }

    /**
     * @param  array<string, scalar|null>  $extra
     * @return array<string, scalar|null>
     */
    public function contextFor(?Model $subject, array $extra = []): array
    {
        $context = [
            'business_name' => $this->business->name,
            'business_phone' => $this->business->phone,
        ];

        if ($subject instanceof Booking) {
            $subject->loadMissing(['customer', 'driver', 'vehicle', 'vehicleType']);
            $pickupAt = $subject->pickup_at->timezone(config('app.timezone'));
            $context += [
                'customer_name' => strtok($subject->lead_passenger_name ?: $subject->customer->name, ' ') ?: $subject->customer->name,
                'reference' => $subject->reference,
                'pickup_at' => $pickupAt->format('D j M Y, H:i'),
                'pickup_date' => $pickupAt->format('D j M Y'),
                'pickup_time' => $pickupAt->format('H:i'),
                'pickup' => $subject->pickup_address,
                'dropoff' => $subject->dropoff_address,
                'vehicle' => $subject->vehicleType?->name,
                'passengers' => $subject->passengers,
                'flight' => $subject->flight_number,
                'total' => Money::pence($subject->total_pence)->format(),
                'balance' => Money::pence($subject->balancePence())->format(),
                'driver_name' => $subject->driver?->first_name,
                'driver_phone' => $subject->driver?->phone,
                'vehicle_description' => $subject->vehicle ? trim("{$subject->vehicle->colour} {$subject->vehicle->make} {$subject->vehicle->model}") : null,
                'vehicle_plate' => $subject->vehicle?->registration,
                'manage_url' => rtrim((string) config('scotland.website_url'), '/').'/manage?ref='.$subject->reference,
                'review_url' => config('scotland.review_url') ?: rtrim((string) config('scotland.website_url'), '/').'/enquiry?service=review&subject='.rawurlencode("Feedback for {$subject->reference}"),
                'free_waiting_minutes' => $subject->quote_snapshot['free_waiting_minutes'] ?? null,
            ];
        }

        return array_merge($context, $extra);
    }
}
