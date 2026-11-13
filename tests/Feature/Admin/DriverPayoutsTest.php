<?php

declare(strict_types=1);

use App\Domain\Fleet\Enums\LedgerEntryKind;
use App\Domain\Fleet\Support\DriverLedger;
use App\Domain\Pricing\Engine\Money;
use App\Filament\Pages\DriverPayouts;
use App\Support\Auth\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Tests\Feature\Helpdesk\hdDriver;
use function Tests\Feature\seedPlatform;
use function Tests\Feature\staff;

/*
 * The driver payouts page lets operations see every active driver's balance and record payouts.
 * It reuses RecordDriverSettlement to move money, so we mainly test access gating and rendering.
 */

beforeEach(function (): void {
    seedPlatform();
    Filament::setCurrentPanel('admin');
});

it('gates driver payouts on fleet pay manage permission', function (): void {
    $this->actingAs(staff(Role::OperationsManager), 'web');
    expect(DriverPayouts::canAccess())->toBeTrue();

    $this->actingAs(staff(Role::BookingAgent), 'web');
    expect(DriverPayouts::canAccess())->toBeFalse();
});

it('renders the payouts page with active drivers', function (): void {
    $driver = hdDriver();

    $this->actingAs(staff(Role::OperationsManager), 'web');

    Livewire::test(DriverPayouts::class)
        ->assertOk()
        ->assertSee($driver->name);
});

it('shows the driver balance on the payouts page', function (): void {
    $driver = hdDriver();

    // Give the driver some earnings so there's a balance
    $driver->deposit(5000, ['kind' => LedgerEntryKind::Earning->value, 'description' => 'Test earning']);

    $this->actingAs(staff(Role::OperationsManager), 'web');

    $ledger = app(DriverLedger::class);
    $balance = $ledger->summary($driver)['balance_pence'];
    expect($balance)->toBe(5000);

    Livewire::test(DriverPayouts::class)
        ->assertOk()
        ->assertSee(Money::pence(5000)->format());
});
