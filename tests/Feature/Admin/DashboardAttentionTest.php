<?php

declare(strict_types=1);

use App\Filament\Widgets\OperationsOverview;
use App\Support\Auth\Role;
use Filament\Facades\Filament;
use Livewire\Livewire;

use function Tests\Feature\seedPlatform;
use function Tests\Feature\staff;

beforeEach(function (): void {
    seedPlatform();
    Filament::setCurrentPanel('admin');
});

it('surfaces failed payments and tickets to answer for a manager', function (): void {
    $this->actingAs(staff(Role::OperationsManager), 'web');

    Livewire::test(OperationsOverview::class)
        ->assertSee('Failed payments')
        ->assertSee('Change requests')
        ->assertSee('Tickets to answer');
});

it('hides the finance and helpdesk stats from a role without those permissions', function (): void {
    // The sales executive has dashboard access but neither financial reports nor the helpdesk.
    $this->actingAs(staff(Role::SalesExecutive), 'web');

    Livewire::test(OperationsOverview::class)
        ->assertDontSee('Failed payments')
        ->assertDontSee('Change requests')
        ->assertDontSee('Tickets to answer');
});
