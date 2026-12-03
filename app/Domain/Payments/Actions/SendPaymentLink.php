<?php

declare(strict_types=1);

namespace App\Domain\Payments\Actions;

use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\PaymentStatus;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Booking\Models\Booking;
use App\Domain\Messaging\Notifications\TemplatedNotification;
use App\Domain\Payments\Contracts\PaymentGateway;
use App\Domain\Payments\Enums\PaymentKind;
use App\Domain\Payments\Enums\PaymentRecordStatus;
use App\Models\User;
use App\Settings\PaymentSettings;

/** Sends the customer a secure payment link by email and SMS (phone and email bookings). */
final readonly class SendPaymentLink
{
    public function __construct(
        private PaymentGateway $gateway,
        private PaymentSettings $settings,
    ) {}

    public function handle(Booking $booking, ?User $actor = null): string
    {
        if (in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::Refunded], true)) {
            throw new BookingRuleViolation('A cancelled or refunded booking cannot be sent a payment link.');
        }

        $amount = $booking->balancePence();
        if ($amount <= 0) {
            throw new BookingRuleViolation('Nothing is left to pay on this booking.');
        }

        $result = $this->gateway->createPaymentLink($booking, $amount, $this->settings->payment_link_valid_hours);
        if (! $result->successful || $result->url === null) {
            throw new BookingRuleViolation($result->error ?? 'The payment link could not be created.');
        }

        $booking->payments()->create([
            'kind' => PaymentKind::Charge,
            'provider' => 'stripe',
            'provider_reference' => $result->reference,
            'method' => 'payment_link',
            'amount_pence' => $amount,
            'status' => PaymentRecordStatus::Pending,
            'processed_by' => $actor?->id,
            'meta' => ['url' => $result->url],
        ]);

        $booking->forceFill(['payment_status' => PaymentStatus::LinkSent])->save();

        $booking->customer->notify(new TemplatedNotification('payment_link', $booking, ['payment_url' => $result->url]));

        return $result->url;
    }
}
