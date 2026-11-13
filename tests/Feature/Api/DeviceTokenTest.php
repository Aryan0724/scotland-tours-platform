<?php

declare(strict_types=1);

use App\Domain\Messaging\Models\DeviceToken;
use App\Models\User;
use App\Support\Auth\Role;
use Laravel\Sanctum\Sanctum;

use function Tests\Feature\seedPlatform;

/*
 * Device token registration and removal for push notifications.
 * Both customer and driver apps call POST/DELETE /api/v1/me/device-tokens.
 */

beforeEach(function (): void {
    seedPlatform();
});

it('registers a device token for a customer', function (): void {
    $user = User::query()->create(['name' => 'Jane Doe', 'email' => 'jane@test.local', 'password' => 'password', 'is_active' => true]);
    $user->assignRole(Role::Customer->value);

    Sanctum::actingAs($user, ['customer']);

    $this->postJson('/api/v1/me/device-tokens', [
        'token' => 'fcm-token-abc123',
        'platform' => 'ios',
        'device_name' => 'iPhone 15',
    ])
        ->assertStatus(201)
        ->assertJsonStructure(['id', 'message']);

    $this->assertDatabaseHas('device_tokens', [
        'user_id' => $user->id,
        'token' => 'fcm-token-abc123',
        'platform' => 'ios',
        'device_name' => 'iPhone 15',
    ]);
});

it('registers a device token for a driver', function (): void {
    $user = User::query()->create(['name' => 'Bob Driver', 'email' => 'bob@test.local', 'password' => 'password', 'is_active' => true]);
    $user->assignRole(Role::Driver->value);

    Sanctum::actingAs($user, ['driver']);

    $this->postJson('/api/v1/me/device-tokens', [
        'token' => 'fcm-token-driver-xyz',
        'platform' => 'android',
    ])
        ->assertStatus(201);

    $this->assertDatabaseHas('device_tokens', [
        'user_id' => $user->id,
        'token' => 'fcm-token-driver-xyz',
        'platform' => 'android',
    ]);
});

it('replaces an existing token instead of duplicating', function (): void {
    $user = User::query()->create(['name' => 'Jane Doe', 'email' => 'jane@test.local', 'password' => 'password', 'is_active' => true]);
    $user->assignRole(Role::Customer->value);

    DeviceToken::query()->create(['user_id' => $user->id, 'token' => 'same-token', 'platform' => 'ios']);

    Sanctum::actingAs($user, ['customer']);

    $this->postJson('/api/v1/me/device-tokens', [
        'token' => 'same-token',
        'platform' => 'android',
    ])
        ->assertStatus(201);

    expect(DeviceToken::query()->where('token', 'same-token')->count())->toBe(1);
    expect(DeviceToken::query()->where('token', 'same-token')->first()->platform)->toBe('android');
});

it('reassigns a token from another user on the same device', function (): void {
    $user1 = User::query()->create(['name' => 'User 1', 'email' => 'u1@test.local', 'password' => 'password', 'is_active' => true]);
    $user1->assignRole(Role::Customer->value);
    $user2 = User::query()->create(['name' => 'User 2', 'email' => 'u2@test.local', 'password' => 'password', 'is_active' => true]);
    $user2->assignRole(Role::Customer->value);

    DeviceToken::query()->create(['user_id' => $user1->id, 'token' => 'shared-device-token', 'platform' => 'ios']);

    Sanctum::actingAs($user2, ['customer']);

    $this->postJson('/api/v1/me/device-tokens', [
        'token' => 'shared-device-token',
        'platform' => 'ios',
    ])
        ->assertStatus(201);

    expect(DeviceToken::query()->where('token', 'shared-device-token')->first()->user_id)->toBe($user2->id);
});

it('removes a device token on sign-out', function (): void {
    $user = User::query()->create(['name' => 'Jane Doe', 'email' => 'jane@test.local', 'password' => 'password', 'is_active' => true]);
    $user->assignRole(Role::Customer->value);

    DeviceToken::query()->create(['user_id' => $user->id, 'token' => 'token-to-remove', 'platform' => 'ios']);

    Sanctum::actingAs($user, ['customer']);

    $this->deleteJson('/api/v1/me/device-tokens', ['token' => 'token-to-remove'])
        ->assertOk();

    $this->assertDatabaseMissing('device_tokens', ['token' => 'token-to-remove']);
});

it('validates the device token request', function (): void {
    $user = User::query()->create(['name' => 'Jane Doe', 'email' => 'jane@test.local', 'password' => 'password', 'is_active' => true]);
    $user->assignRole(Role::Customer->value);

    Sanctum::actingAs($user, ['customer']);

    $this->postJson('/api/v1/me/device-tokens', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['token', 'platform']);
});

it('rejects unauthenticated requests', function (): void {
    $this->postJson('/api/v1/me/device-tokens', [
        'token' => 'some-token',
        'platform' => 'ios',
    ])
        ->assertStatus(401);
});
