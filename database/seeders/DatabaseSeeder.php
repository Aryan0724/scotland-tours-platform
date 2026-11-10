<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * `php artisan db:seed` sets up everything a fresh install needs: roles, the owner's
 * account, the catalogue, message templates and the starter website. Demo data (drivers, bookings, leads...)
 * is added only outside production, or with `--class=DemoSeeder`.
 */
final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            OwnerSeeder::class,
            CatalogueSeeder::class,
            PricingSeeder::class,
            MessageTemplateSeeder::class,
            HelpdeskSeeder::class,
            ContentSeeder::class,
        ]);

        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
