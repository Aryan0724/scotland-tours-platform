<?php

declare(strict_types=1);

use App\Domain\Customer\Actions\MergeCustomers;
use App\Domain\Customer\Models\Customer;

it('moves history to the kept customer and archives the duplicate', function (): void {
    $keep = Customer::query()->create(['name' => 'Sarah Mitchell', 'email' => 'sarah@example.com', 'tags' => ['vip']]);
    $dupe = Customer::query()->create(['name' => 'S Mitchell', 'phone' => '+44 7700 900201', 'tags' => ['repeat'], 'notes' => 'Prefers estate cars']);

    app(MergeCustomers::class)->handle($keep, $dupe);

    $keep->refresh();
    expect($keep->phone)->toBe('+44 7700 900201')
        ->and($keep->tags)->toEqualCanonicalizing(['vip', 'repeat'])
        ->and($keep->notes)->toContain('estate')
        ->and(Customer::withTrashed()->find($dupe->id)->merged_into_id)->toBe($keep->id)
        ->and(Customer::query()->find($dupe->id))->toBeNull();
});

it('refuses to merge a customer into itself', function (): void {
    $c = Customer::query()->create(['name' => 'A']);
    app(MergeCustomers::class)->handle($c, $c);
})->throws(InvalidArgumentException::class);
