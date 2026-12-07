<?php

declare(strict_types=1);

use App\Domain\Booking\Actions\CreateBooking;
use App\Domain\Booking\Data\BookingData;
use App\Domain\Booking\Data\CustomerData;
use App\Domain\Booking\Data\JourneyData;
use App\Domain\Booking\Enums\BookingSource;
use App\Domain\Booking\Enums\PaymentMethod;
use App\Domain\Booking\Models\Booking;
use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Crm\Models\Lead;
use App\Domain\Crm\Models\Quotation;
use App\Domain\Crm\Notifications\QuotationNotification;
use App\Domain\Documents\Actions\IssueReceipt;
use App\Domain\Documents\Support\DocumentPdf;
use App\Domain\Messaging\Models\MessageLog;
use App\Domain\Messaging\Notifications\TemplatedNotification;
use App\Domain\Payments\Actions\RecordPayment;
use App\Domain\Pricing\Engine\ServiceType;
use App\Support\Auth\Role;
use Carbon\CarbonImmutable;
use Elegantly\Invoices\Models\Invoice;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Notification;

use function Tests\Feature\seedPlatform;
use function Tests\Feature\staff;

beforeEach(function (): void {
    seedPlatform();
    Notification::fake();
});

function receiptBooking(PaymentMethod $method = PaymentMethod::Card, bool $return = false): Booking
{
    return app(CreateBooking::class)->handle(new BookingData(
        journey: new JourneyData(
            service: ServiceType::Transfer,
            vehicleTypeId: (int) VehicleType::query()->where('code', 'saloon')->value('id'),
            pickup: ['location_id' => Location::query()->where('slug', 'edinburgh-airport')->value('id')],
            dropoff: ['address' => 'Princes Street, Edinburgh', 'postcode' => 'EH2 2EQ', 'latitude' => 55.9533, 'longitude' => -3.1893],
            pickupAt: CarbonImmutable::now()->addDays(3)->setTime(12, 0),
            passengers: 2,
            returnJourney: $return,
            returnAt: $return ? CarbonImmutable::now()->addDays(6)->setTime(15, 0) : null,
        ),
        customer: new CustomerData('Fiona Grant', 'fiona@example.com', '+44 7400 123456'),
        source: BookingSource::Phone,
        paymentMethod: $method,
    ), staff(Role::BookingAgent));
}

it('emails the receipt once a booking is paid in full', function (): void {
    $booking = receiptBooking();
    app(RecordPayment::class)->handle($booking, 'pi_test_1', $booking->total_pence, 'card');

    Notification::assertSentTo($booking->customer, TemplatedNotification::class, fn (TemplatedNotification $n): bool => $n->templateKey === 'payment_receipt');
    Notification::assertSentTo($booking->customer, TemplatedNotification::class, fn (TemplatedNotification $n): bool => $n->templateKey === 'booking_confirmed');
});

it('records one numbered receipt per booking with the booking totals', function (): void {
    $booking = receiptBooking(return: true);
    app(RecordPayment::class)->handle($booking, 'pi_test_2', $booking->total_pence, 'card');

    $receipt = app(IssueReceipt::class)->handle($booking->refresh());
    $again = app(IssueReceipt::class)->handle($booking->returnLeg); // the return leg shares it

    expect($again->id)->toBe($receipt->id)
        ->and(Invoice::query()->count())->toBe(1)
        ->and($receipt->serial_number)->toBe('RC-'.now()->format('ym').'-0001')
        ->and($receipt->state)->toBe('paid')
        ->and($receipt->total_amount->getMinorAmount()->toInt())->toBe($booking->total_pence)
        ->and($receipt->items->sum(fn ($i) => $i->unit_price->getMinorAmount()->toInt()))->toBe($booking->total_pence)
        ->and($booking->customer->receipts()->count())->toBe(1);
});

it('refuses a receipt before anything is paid', function (): void {
    app(IssueReceipt::class)->handle(receiptBooking(PaymentMethod::PayDriver));
})->throws(DomainException::class);

it('attaches the receipt PDF to the email and logs what was sent', function (): void {
    $booking = receiptBooking();
    app(RecordPayment::class)->handle($booking, 'pi_test_3', $booking->total_pence, 'card');
    $booking->refresh();

    $notification = new TemplatedNotification('payment_receipt', $booking);
    $mail = $notification->toMail($booking->customer);

    expect($mail->rawAttachments)->toHaveCount(1)
        ->and(substr($mail->rawAttachments[0]['data'], 0, 4))->toBe('%PDF')
        ->and($mail->rawAttachments[0]['name'])->toStartWith('Receipt RC-')
        ->and($notification->document)->toStartWith('RC-')
        ->and($notification->title)->toContain($booking->reference);

    event(new NotificationSent($booking->customer, $notification, 'mail'));

    $log = MessageLog::query()->sole();
    expect($log->template_key)->toBe('payment_receipt')
        ->and($log->channel->value)->toBe('mail')
        ->and($log->recipient)->toBe('fiona@example.com')
        ->and($log->document)->toBe($notification->document)
        ->and($booking->messageLogs()->count())->toBe(1);
});

it('renders the receipt, booking confirmation and quotation as PDFs', function (): void {
    $booking = receiptBooking(return: true);
    app(RecordPayment::class)->handle($booking, 'pi_test_4', $booking->total_pence, 'card');
    $pdf = app(DocumentPdf::class);

    $receipt = $pdf->render($pdf->receipt(app(IssueReceipt::class)->handle($booking->refresh())));
    $confirmation = $pdf->render($pdf->confirmation($booking));

    $lead = Lead::query()->forceCreate(['name' => 'Ailsa Ross', 'email' => 'ailsa@example.com', 'source' => 'website', 'stage' => 'new']);
    $quotation = Quotation::query()->forceCreate([
        'lead_id' => $lead->id, 'number' => 'Q-TEST-0001', 'status' => 'draft', 'total_pence' => 52000, 'valid_until' => now()->addDays(14)->toDateString(),
        'items' => [['label' => 'Full-day Highlands tour', 'quantity' => 2, 'unit_pence' => 26000]],
    ]);
    $quote = $pdf->render($pdf->quotation($quotation));

    foreach ([$receipt, $confirmation, $quote] as $bytes) {
        expect(substr($bytes, 0, 4))->toBe('%PDF');
    }

    $mail = (new QuotationNotification($quotation))->toMail(Notification::route('mail', 'ailsa@example.com'));
    expect($mail->rawAttachments)->toHaveCount(1);
});

it('downloads the booking confirmation PDF over HTTP for authorised staff only', function (): void {
    $booking = receiptBooking();

    $this->get(route('admin.bookings.confirmation-pdf', $booking))
        ->assertRedirect();

    $this->actingAs(staff(Role::Customer), 'web')
        ->get(route('admin.bookings.confirmation-pdf', $booking))
        ->assertForbidden();

    $response = $this->actingAs(staff(Role::OperationsManager), 'web')
        ->get(route('admin.bookings.confirmation-pdf', $booking))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect(substr((string) $response->getContent(), 0, 4))->toBe('%PDF');
});
