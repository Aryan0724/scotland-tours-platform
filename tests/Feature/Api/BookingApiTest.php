<?php

declare(strict_types=1);

use App\Domain\Booking\Actions\ReviewChangeRequest;
use App\Domain\Booking\Enums\BookingStatus;
use App\Domain\Booking\Enums\PaymentStatus;
use App\Domain\Booking\Models\Booking;
use App\Domain\Catalog\Models\Location;
use App\Domain\Catalog\Models\VehicleType;
use App\Domain\Customer\Models\Customer;
use App\Domain\Messaging\Notifications\StaffAlert;
use App\Domain\Payments\Actions\RecordPayment;
use App\Domain\Payments\Actions\SendPaymentLink;
use App\Domain\Payments\Contracts\PaymentGateway;
use App\Models\User;
use App\Support\Api\ManageToken;
use App\Support\Auth\Role;
use Illuminate\Support\Facades\Notification;

use function Tests\Feature\seedPlatform;
use function Tests\Feature\staff;

beforeEach(function (): void {
    seedPlatform();
    Notification::fake();
});

function bookingPayload(array $overrides = []): array
{
    return array_replace_recursive([
        'pickup' => ['location_id' => Location::query()->where('slug', 'edinburgh-airport')->value('id')],
        'dropoff' => ['address' => '12 Royal Terrace, Edinburgh', 'postcode' => 'EH7 5AB', 'latitude' => 55.9571, 'longitude' => -3.1784],
        'pickup_at' => now()->addDays(5)->setTime(10, 0)->toIso8601String(),
        'passengers' => 2,
        'luggage' => 2,
        'vehicle_type_id' => VehicleType::query()->where('code', 'saloon')->value('id'),
        'flight_number' => 'BA1442',
        'customer' => ['name' => 'Sarah Mitchell', 'email' => 'Sarah@Example.com', 'phone' => '+44 7400 123456'],
        'payment_method' => 'card',
        'accept_terms' => true,
    ], $overrides);
}

it('creates a pending card booking and returns a payment client secret', function (): void {
    $response = $this->postJson('/api/v1/bookings', bookingPayload());

    $response->assertCreated()
        ->assertJsonPath('booking.status.value', 'pending')
        ->assertJsonPath('booking.total.pence', 3500)
        ->assertJsonStructure(['manage_token', 'payment' => ['client_secret']]);

    $booking = Booking::query()->firstOrFail();
    expect($booking->customer->email)->toBe('sarah@example.com')
        ->and($booking->payments()->count())->toBe(1);
});

it('confirms the booking when the payment webhook arrives, once', function (): void {
    $this->postJson('/api/v1/bookings', bookingPayload())->assertCreated();
    $booking = Booking::query()->firstOrFail();
    $intent = $booking->payments()->value('provider_reference');

    $event = ['type' => 'payment_succeeded', 'reference' => $intent, 'booking_reference' => $booking->reference, 'amount_pence' => 3500, 'method' => 'card'];

    $this->postJson('/api/v1/webhooks/stripe', $event, ['Stripe-Signature' => 'fake-signature'])->assertOk();
    $this->postJson('/api/v1/webhooks/stripe', $event, ['Stripe-Signature' => 'fake-signature'])->assertOk(); // Stripe retry

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->paid_pence)->toBe(3500);
});

it('rejects a webhook without a valid signature', function (): void {
    $this->postJson('/api/v1/webhooks/stripe', ['type' => 'payment_succeeded'], ['Stripe-Signature' => 'nope'])->assertStatus(400);
});

it('confirms pay-the-driver bookings straight away', function (): void {
    $this->postJson('/api/v1/bookings', bookingPayload(['payment_method' => 'pay_driver']))
        ->assertCreated()
        ->assertJsonPath('booking.status.value', 'confirmed')
        ->assertJsonPath('payment', null);
});

it('does not let the browser choose invoice payment', function (): void {
    $this->postJson('/api/v1/bookings', bookingPayload(['payment_method' => 'invoice']))->assertUnprocessable();
});

it('creates a linked return booking', function (): void {
    $this->postJson('/api/v1/bookings', bookingPayload([
        'return_journey' => true,
        'return_at' => now()->addDays(9)->setTime(16, 0)->toIso8601String(),
    ]))->assertCreated();

    expect(Booking::query()->count())->toBe(2)
        ->and(Booking::query()->whereNotNull('return_of_id')->value('total_pence'))->toBe(0);
});

it('lets a customer look up, preview and cancel with the manage token only', function (): void {
    $this->postJson('/api/v1/bookings', bookingPayload(['payment_method' => 'pay_driver']))->assertCreated();
    $booking = Booking::query()->firstOrFail();

    $this->postJson('/api/v1/bookings/lookup', ['reference' => $booking->reference, 'email' => 'wrong@example.com'])->assertNotFound();

    $token = $this->postJson('/api/v1/bookings/lookup', ['reference' => strtolower($booking->reference), 'email' => 'sarah@example.com'])
        ->assertOk()->json('manage_token');
    expect($token)->toBe(ManageToken::for($booking));

    $this->getJson("/api/v1/bookings/{$booking->reference}")->assertNotFound();
    $this->getJson("/api/v1/bookings/{$booking->reference}/cancellation", ['X-Manage-Token' => $token])->assertOk()->assertJsonPath('can_cancel', true);
    $this->postJson("/api/v1/bookings/{$booking->reference}/cancel", [], ['X-Manage-Token' => $token])->assertOk();

    expect($booking->refresh()->status)->toBe(BookingStatus::Cancelled);
});

it('records a change request for staff to approve, priced up front', function (): void {
    $manager = staff(Role::OperationsManager);
    $this->postJson('/api/v1/bookings', bookingPayload(['payment_method' => 'pay_driver']))->assertCreated();
    $booking = Booking::query()->firstOrFail();

    $this->postJson("/api/v1/bookings/{$booking->reference}/change-requests", [
        'vehicle_type_id' => VehicleType::query()->where('code', 'executive')->value('id'),
    ], ['X-Manage-Token' => ManageToken::for($booking)])
        ->assertStatus(202)
        ->assertJsonPath('new_total.pence', 7800);

    expect($booking->changeRequests()->count())->toBe(1)
        ->and($booking->refresh()->total_pence)->toBe(3500); // unchanged until approved

    Notification::assertSentTo($manager, StaffAlert::class, fn (StaffAlert $alert): bool => str_contains($alert->title, $booking->reference));
});

it('leaves the booking pending if the card provider fails', function (): void {
    app(PaymentGateway::class)->failNext = true;

    $this->postJson('/api/v1/bookings', bookingPayload())->assertStatus(502);
    expect(Booking::query()->value('status'))->toBe(BookingStatus::Pending);
});

it('lets a sanctum-authenticated customer create and manage bookings without X-Manage-Token', function (): void {
    $user = User::query()->create([
        'name' => 'App Customer',
        'email' => 'appcustomer@example.com',
        'password' => 'password',
        'is_active' => true,
    ]);
    $user->forceFill(['email_verified_at' => now()])->save();
    $user->assignRole(Role::Customer->value);
    $customer = Customer::query()->create(['user_id' => $user->id, 'name' => 'App Customer', 'email' => 'appcustomer@example.com']);
    $token = $user->createToken('ios', ['customer'])->plainTextToken;

    $created = $this->withToken($token)->postJson('/api/v1/bookings', bookingPayload([
        'payment_method' => 'pay_driver',
        'customer' => ['name' => 'Different Name', 'email' => 'other@example.com', 'phone' => '+44 7400 123456'],
    ]))->assertCreated();

    $reference = $created->json('booking.reference');
    expect(Booking::query()->where('reference', $reference)->value('customer_id'))->toBe($customer->id);

    $this->withToken($token)->getJson("/api/v1/bookings/{$reference}")->assertOk();
    $this->withToken($token)->postJson("/api/v1/bookings/{$reference}/cancel")->assertOk();
    expect(Booking::query()->where('reference', $reference)->value('status'))->toBe(BookingStatus::Cancelled);
});

it('updates payment status to unpaid and collects only the extra difference when a paid booking increases in fare', function (): void {
    $manager = staff(Role::OperationsManager);
    $this->postJson('/api/v1/bookings', bookingPayload())->assertCreated();
    $booking = Booking::query()->firstOrFail();

    app(RecordPayment::class)->handle($booking, 'pi_initial', 3500, 'card');
    expect($booking->refresh()->payment_status)->toBe(PaymentStatus::Paid)
        ->and($booking->balancePence())->toBe(0);

    $this->postJson("/api/v1/bookings/{$booking->reference}/change-requests", [
        'vehicle_type_id' => VehicleType::query()->where('code', 'executive')->value('id'),
    ], ['X-Manage-Token' => ManageToken::for($booking)])
        ->assertStatus(202)
        ->assertJsonPath('new_total.pence', 7800);

    $changeRequest = $booking->changeRequests()->firstOrFail();
    app(ReviewChangeRequest::class)->approve($changeRequest, $manager);

    $booking->refresh();
    expect($booking->total_pence)->toBe(7800)
        ->and($booking->paid_pence)->toBe(3500)
        ->and($booking->balancePence())->toBe(4300)
        ->and($booking->payment_status)->toBe(PaymentStatus::Unpaid);

    app(SendPaymentLink::class)->handle($booking, $manager);
    expect($booking->refresh()->payment_status)->toBe(PaymentStatus::LinkSent)
        ->and($booking->payments()->latest('id')->value('amount_pence'))->toBe(4300);

    app(RecordPayment::class)->handle($booking, 'pi_extra', 4300, 'payment_link');
    expect($booking->refresh()->paid_pence)->toBe(7800)
        ->and($booking->balancePence())->toBe(0)
        ->and($booking->payment_status)->toBe(PaymentStatus::Paid);
});
