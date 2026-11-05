<?php

declare(strict_types=1);

namespace App\Filament\Resources\Bookings\Pages;

use App\Domain\Booking\Actions\CreateBooking as CreateBookingAction;
use App\Domain\Booking\Data\BookingData;
use App\Domain\Booking\Data\CustomerData;
use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\PaymentMethod;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Crm\Actions\MoveLead;
use App\Domain\Crm\Models\Lead;
use App\Domain\Customer\Models\Customer;
use App\Domain\Payments\Actions\SendPaymentLink;
use App\Domain\Pricing\Engine\Exceptions\UnquotableJourney;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\Bookings\Schemas\BookingForm;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/** Phone, email and walk-in bookings, created through the same action as online bookings. */
class CreateBooking extends CreateRecord
{
    protected static string $resource = BookingResource::class;

    public function mount(): void
    {
        parent::mount();

        // Prefill from a CRM lead or a customer page. Merged onto the defaults, because
        // fill() with partial state would otherwise clear them.
        $prefill = [];
        $leadId = request()->integer('lead');
        $customerId = request()->integer('customer');
        if ($leadId > 0 && ($lead = Lead::query()->find($leadId)) !== null) {
            $prefill = [
                'lead_id' => $lead->id,
                'customer_id' => $lead->customer_id,
                'customer_name' => $lead->name,
                'customer_email' => $lead->email,
                'customer_phone' => $lead->phone,
                'passengers' => $lead->passengers ?? 2,
                'partner_id' => $lead->partner_id,
                'source' => BookingSource::Quotation->value,
            ];
        } elseif ($customerId > 0 && ($customer = Customer::query()->notMerged()->find($customerId)) !== null) {
            $prefill = [
                'customer_id' => $customer->id,
                'customer_name' => $customer->name,
                'customer_email' => $customer->email,
                'customer_phone' => $customer->phone,
            ];
        }

        if ($prefill !== []) {
            $this->form->fill([...($this->data ?? []), ...$prefill]);
        }
    }

    protected function handleRecordCreation(array $data): Model
    {
        /** @var User $staff */
        $staff = auth()->user();

        $source = BookingSource::from($data['source']);
        if (filled($data['partner_id'] ?? null) && $source === BookingSource::Phone) {
            $source = BookingSource::PartnerStaff;
        }

        $bookingData = new BookingData(
            journey: BookingForm::journeyFrom($data),
            customer: new CustomerData(
                name: (string) ($data['customer_name'] ?? ''),
                email: $data['customer_email'] ?? null,
                phone: $data['customer_phone'] ?? null,
                source: $source->value,
            ),
            source: $source,
            paymentMethod: PaymentMethod::from($data['payment_method']),
            leadPassengerName: $data['lead_passenger_name'] ?? null,
            leadPassengerPhone: $data['lead_passenger_phone'] ?? null,
            customerNotes: $data['customer_notes'] ?? null,
            internalNotes: $data['internal_notes'] ?? null,
            flags: array_values($data['flags'] ?? []),
            leadId: filled($data['lead_id'] ?? null) ? (int) $data['lead_id'] : null,
            existingCustomerId: filled($data['customer_id'] ?? null) ? (int) $data['customer_id'] : null,
        );

        try {
            $booking = app(CreateBookingAction::class)->handle($bookingData, $staff);
        } catch (BookingRuleViolation|UnquotableJourney $exception) {
            Notification::make()->danger()->title('The booking was not saved')->body($exception->getMessage())->persistent()->send();
            $this->halt();
        }

        if ($booking->lead_id !== null && ($lead = Lead::query()->find($booking->lead_id)) !== null && ! $lead->stage->isClosed()) {
            app(MoveLead::class)->markConverted($lead, $booking, $staff);
        }

        if ($booking->payment_method === PaymentMethod::PaymentLink) {
            try {
                app(SendPaymentLink::class)->handle($booking, $staff);
            } catch (BookingRuleViolation $exception) {
                Notification::make()->warning()->title('Booking saved, but the payment link was not sent')->body($exception->getMessage())->persistent()->send();
            }
        }

        return $booking;
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Booking created';
    }

    protected function getRedirectUrl(): string
    {
        return BookingResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
