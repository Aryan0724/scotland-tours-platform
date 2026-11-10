<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Support\Auth\Role;
use Database\Seeders\CatalogueSeeder;
use Database\Seeders\ContentSeeder;
use Database\Seeders\HelpdeskSeeder;
use Database\Seeders\MessageTemplateSeeder;
use Database\Seeders\PricingSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;

/** Shared set-up for feature tests: the real catalogue and roles, as a fresh install has. */
function seedPlatform(): void
{
    test()->seed([RolesAndPermissionsSeeder::class, CatalogueSeeder::class, PricingSeeder::class, MessageTemplateSeeder::class, HelpdeskSeeder::class]);
}

/** The starter website pages and menus on top of the platform data. */
function seedWebsite(): void
{
    seedPlatform();
    test()->seed(ContentSeeder::class);
}

function staff(Role $role = Role::SuperAdmin): User
{
    $user = User::query()->create([
        'name' => $role->label(),
        'email' => $role->value.'@test.local',
        'password' => 'password',
        'is_active' => true,
    ]);
    $user->assignRole($role->value);

    return $user;
}
