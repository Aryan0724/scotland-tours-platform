<?php

declare(strict_types=1);

use App\Domain\Booking\Models\Booking;
use App\Domain\Customer\Actions\EraseCustomerData;
use App\Domain\Customer\Actions\ExportCustomerData;
use App\Domain\Customer\Models\Customer;
use App\Support\Auth\Role;

use function Tests\Feature\Helpdesk\hdDriver;
use function Tests\Feature\Helpdesk\hdJob;
use function Tests\Feature\seedPlatform;
use function Tests\Feature\staff;

beforeEach(function (): void {
    seedPlatform();
});

it('exports everything held about a customer', function (): void {
    $job = hdJob(hdDriver());
    $customer = Customer::findOrFail($job->customer_id);

    $data = app(ExportCustomerData::class)->handle($customer);

    expect($data['profile']['email'])->toBe($customer->email)
        ->and($data['bookings'])->toHaveCount(1)
        ->and($data['bookings'][0]['reference'])->toBe($job->reference);
});

it('erases personal data while keeping the anonymised booking', function (): void {
    $job = hdJob(hdDriver());
    $customer = Customer::findOrFail($job->customer_id);

    app(EraseCustomerData::class)->handle($customer, staff(Role::OperationsManager));

    $customer->refresh();
    expect($customer->name)->toBe('Erased customer')
        ->and($customer->email)->toBeNull()
        ->and($customer->phone)->toBeNull()
        ->and($customer->marketing_opt_in)->toBeFalse()
        ->and(Booking::query()->whereKey($job->id)->exists())->toBeTrue();
});
