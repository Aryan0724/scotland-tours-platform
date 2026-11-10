<?php

declare(strict_types=1);

namespace Database\Seeders;

use Coderflex\LaravelTicket\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Ticket categories customers and drivers pick from in the apps. Safe to re-run: existing
 * categories (and any renaming the owner did) are kept; missing ones are added.
 */
final class HelpdeskSeeder extends Seeder
{
    private const CATEGORIES = [
        'lost-property' => 'Lost property',
        'complaint' => 'Complaint',
        'payment-refund' => 'Payment or refund',
        'booking-change' => 'Change or cancel a booking',
        'driver-vehicle' => 'Driver or vehicle',
        'app-problem' => 'Problem with the app',
        'other' => 'Something else',
    ];

    public function run(): void
    {
        foreach (self::CATEGORIES as $slug => $name) {
            Category::query()->firstOrCreate(['slug' => $slug], ['name' => $name, 'is_visible' => true]);
        }
    }
}
