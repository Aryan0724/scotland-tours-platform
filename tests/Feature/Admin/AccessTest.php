<?php

declare(strict_types=1);

use App\Filament\Resources\Staff\StaffResource;
use App\Models\User;
use App\Support\Auth\Permission;
use App\Support\Auth\Role;
use Filament\Facades\Filament;

use function Tests\Feature\seedPlatform;
use function Tests\Feature\staff;

beforeEach(fn () => seedPlatform());

it('lets active staff into the admin panel and keeps others out', function (): void {
    $panel = Filament::getPanel('admin');

    expect(staff(Role::BookingAgent)->canAccessPanel($panel))->toBeTrue();

    $driver = User::query()->create(['name' => 'D', 'email' => 'd@test.local', 'password' => 'x', 'is_active' => true]);
    $driver->assignRole(Role::Driver->value);
    expect($driver->canAccessPanel($panel))->toBeFalse();

    $leaver = staff(Role::SupportStaff);
    $leaver->deactivate();
    expect($leaver->refresh()->canAccessPanel($panel))->toBeFalse();
});

it('follows the access table in the admin guide', function (): void {
    $agent = staff(Role::BookingAgent);
    $sales = staff(Role::SalesExecutive);
    $support = staff(Role::SupportStaff);

    expect($agent->can(Permission::BookingsCreate))->toBeTrue()
        ->and($agent->can(Permission::BookingsRefund))->toBeFalse()
        ->and($agent->can(Permission::PartnerTermsManage))->toBeFalse()
        ->and($sales->can(Permission::CrmManage))->toBeTrue()
        ->and($sales->can(Permission::CrmViewAll))->toBeFalse()
        ->and($support->can(Permission::BookingsCancel))->toBeFalse();
});

it('never lets anyone delete staff accounts, not even a Super Admin', function (): void {
    $owner = staff(Role::SuperAdmin);
    $agent = staff(Role::BookingAgent);

    expect($owner->can('delete', $agent))->toBeFalse()
        ->and($owner->can('deactivate', $agent))->toBeTrue()
        ->and($owner->can('deactivate', $owner))->toBeFalse();
});

it('only offers the Super Admin role to Super Admins', function (): void {
    $this->actingAs(staff(Role::OperationsManager));
    expect(StaffResource::assignableRoles())->not->toHaveKey(Role::SuperAdmin->value);

    $this->actingAs(staff(Role::SuperAdmin));
    expect(StaffResource::assignableRoles())->toHaveKey(Role::SuperAdmin->value);
});

it('renders the main admin screens for the owner', function (string $path): void {
    $this->actingAs(staff(Role::SuperAdmin))->get($path)->assertOk();
})->with([
    '/admin',
    '/admin/bookings',
    '/admin/bookings/create',
    '/admin/dispatch',
    '/admin/price-calculator',
    '/admin/drivers',
    '/admin/vehicles',
    '/admin/customers',
    '/admin/partners',
    '/admin/partner-statements',
    '/admin/leads',
    '/admin/transfer-routes',
    '/admin/message-templates',
    '/admin/staff',
    '/admin/roles',
    '/admin/activity-log',
    '/admin/reports',
    '/admin/settings/manage-business',
    '/admin/settings/manage-integrations',
    '/admin/pages',
    '/admin/pages/create',
    '/admin/menus',
]);
