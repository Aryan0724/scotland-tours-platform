<?php

declare(strict_types=1);

use App\Domain\Customer\Models\Customer;
use App\Domain\Messaging\Channels\PushChannel;
use App\Domain\Messaging\Models\DeviceToken;
use App\Domain\Messaging\Models\MessageLog;
use App\Domain\Messaging\Push\LogPush;
use App\Domain\Messaging\Push\PushManager;
use App\Domain\Messaging\Push\PushMessage;
use App\Models\User;
use App\Support\Auth\Role;
use Illuminate\Notifications\Notification;

use function Tests\Feature\seedPlatform;

/*
 * The PushChannel sends a push notification to every device token the user has
 * and logs each attempt to the message log.
 */

beforeEach(function (): void {
    seedPlatform();
    app(PushManager::class)->fake(new LogPush);
});

it('sends push to all device tokens and logs them', function (): void {
    $user = User::query()->create(['name' => 'Alice', 'email' => 'alice@test.local', 'password' => 'password', 'is_active' => true]);
    $user->assignRole(Role::Customer->value);

    DeviceToken::query()->create(['user_id' => $user->id, 'token' => 'token-a', 'platform' => 'ios']);
    DeviceToken::query()->create(['user_id' => $user->id, 'token' => 'token-b', 'platform' => 'android']);

    $notification = new class extends Notification
    {
        public string $templateKey = 'test_push';

        public function toPush(object $notifiable): PushMessage
        {
            return new PushMessage(title: 'Test title', body: 'Test body');
        }
    };

    $channel = app(PushChannel::class);
    $channel->send($user, $notification);

    expect(MessageLog::query()->where('channel', 'push')->count())->toBe(2);
    expect(MessageLog::query()->where('channel', 'push')->where('status', 'sent')->count())->toBe(2);
});

it('skips users with no device tokens', function (): void {
    $user = User::query()->create(['name' => 'Alice', 'email' => 'alice@test.local', 'password' => 'password', 'is_active' => true]);
    $user->assignRole(Role::Customer->value);

    $notification = new class extends Notification
    {
        public string $templateKey = 'test_push';

        public function toPush(object $notifiable): PushMessage
        {
            return new PushMessage(title: 'Test', body: 'Body');
        }
    };

    $channel = app(PushChannel::class);
    $channel->send($user, $notification);

    expect(MessageLog::query()->where('channel', 'push')->count())->toBe(0);
});

it('resolves user_id from a Customer model instead of using customer.id', function (): void {
    $wrongUser = User::query()->create(['name' => 'Wrong', 'email' => 'wrong@test.local', 'password' => 'password', 'is_active' => true]);
    $realUser = User::query()->create(['name' => 'Real', 'email' => 'real@test.local', 'password' => 'password', 'is_active' => true]);
    $realUser->assignRole(Role::Customer->value);

    // Ensure customer.id (1) != realUser.id (2)
    $customer = Customer::query()->create(['user_id' => $realUser->id, 'name' => 'Real Customer', 'email' => 'real@test.local']);
    DeviceToken::query()->create(['user_id' => $wrongUser->id, 'token' => 'wrong-token', 'platform' => 'ios']);
    DeviceToken::query()->create(['user_id' => $realUser->id, 'token' => 'real-token', 'platform' => 'android']);

    $notification = new class extends Notification
    {
        public string $templateKey = 'test_push';

        public function toPush(object $notifiable): PushMessage
        {
            return new PushMessage(title: 'Test', body: 'Body');
        }
    };

    app(PushChannel::class)->send($customer, $notification);

    expect(MessageLog::query()->where('channel', 'push')->count())->toBe(1)
        ->and(MessageLog::query()->where('channel', 'push')->value('recipient'))->toStartWith('push:android:');
});

it('skips guest customers with no user_id', function (): void {
    $user = User::query()->create(['name' => 'Other', 'email' => 'other@test.local', 'password' => 'password', 'is_active' => true]);
    DeviceToken::query()->create(['user_id' => $user->id, 'token' => 'other-token', 'platform' => 'ios']);
    $guest = Customer::query()->create(['name' => 'Guest', 'email' => 'guest@test.local']);

    $notification = new class extends Notification
    {
        public string $templateKey = 'test_push';

        public function toPush(object $notifiable): PushMessage
        {
            return new PushMessage(title: 'Test', body: 'Body');
        }
    };

    app(PushChannel::class)->send($guest, $notification);

    expect(MessageLog::query()->where('channel', 'push')->count())->toBe(0);
});
