<?php

declare(strict_types=1);

use App\Domain\Messaging\Models\MessageLog;
use App\Domain\Payments\Models\Payment;
use App\Filament\Resources\MessageLogs\MessageLogResource;
use App\Filament\Resources\MessageLogs\Pages\ListMessageLogs;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\PaymentResource;
use App\Support\Auth\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Tests\Feature\Helpdesk\hdDriver;
use function Tests\Feature\Helpdesk\hdJob;
use function Tests\Feature\seedPlatform;
use function Tests\Feature\staff;

/*
 * The business-wide payments ledger and the sent-message log: read-only oversight views, gated
 * on their own permissions so they don't widen what a plain booking agent can see.
 */

beforeEach(function (): void {
    seedPlatform();
    Filament::setCurrentPanel('admin');
});

it('gates the payments ledger on financial reports, not plain booking view', function (): void {
    $this->actingAs(staff(Role::OperationsManager), 'web');
    expect(PaymentResource::canViewAny())->toBeTrue();

    // A booking agent can open a booking's own payments, but not the whole-business ledger.
    $this->actingAs(staff(Role::BookingAgent), 'web');
    expect(PaymentResource::canViewAny())->toBeFalse();
});

it('lists charges and refunds across bookings for a finance manager', function (): void {
    $job = hdJob(hdDriver());
    Payment::query()->create([
        'booking_id' => $job->id, 'kind' => 'charge', 'provider' => 'stripe',
        'method' => 'card', 'amount_pence' => 12345, 'status' => 'succeeded',
    ]);

    $this->actingAs(staff(Role::OperationsManager), 'web');

    Livewire::test(ListPayments::class)
        ->assertOk()
        ->assertSee($job->reference)
        ->assertSee('£123.45');
});

it('gates the message log on the messaging permission', function (): void {
    $this->actingAs(staff(Role::OperationsManager), 'web');
    expect(MessageLogResource::canViewAny())->toBeTrue();

    $this->actingAs(staff(Role::BookingAgent), 'web');
    expect(MessageLogResource::canViewAny())->toBeFalse();
});

it('shows sent and failed messages in the log', function (): void {
    MessageLog::query()->create([
        'channel' => 'mail', 'recipient' => 'sent@example.com',
        'template_key' => 'booking_confirmed', 'title' => 'Your booking', 'status' => 'sent',
    ]);
    MessageLog::query()->create([
        'channel' => 'sms', 'recipient' => '+447700900123',
        'template_key' => 'driver_on_the_way', 'status' => 'failed', 'error' => 'Carrier rejected',
    ]);

    $this->actingAs(staff(Role::OperationsManager), 'web');

    Livewire::test(ListMessageLogs::class)
        ->assertOk()
        ->assertSee('sent@example.com')
        ->assertSee('+447700900123');
});
