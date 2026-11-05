<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Support\Auth\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * The first Super Admin, from OWNER_EMAIL / OWNER_NAME / OWNER_PASSWORD. Without a
 * password a random one is generated and printed once; use "Forgot password" to set yours.
 */
final class OwnerSeeder extends Seeder
{
    public function run(): void
    {
        $email = strtolower((string) env('OWNER_EMAIL', 'owner@example.com'));
        $password = (string) env('OWNER_PASSWORD', '');
        $generated = $password === '';

        $user = User::query()->firstOrCreate(['email' => $email], [
            'name' => (string) env('OWNER_NAME', 'Owner'),
            'password' => $generated ? Str::password(20) : $password,
            'is_active' => true,
            'receives_alerts' => true,
        ]);

        if ($user->wasRecentlyCreated && $generated) {
            $user->forceFill(['password' => $plain = Str::password(20)])->save();
            $this->command?->warn("Owner account {$email} created with password: {$plain}");
            $this->command?->warn('Change it after signing in, and set up two-step sign-in from your profile.');
        }

        $user->assignRole(Role::SuperAdmin->value);
    }
}
