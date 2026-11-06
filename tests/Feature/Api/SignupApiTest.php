<?php

declare(strict_types=1);

use App\Domain\Auth\Models\VerificationCode;
use App\Domain\Auth\Notifications\VerificationCodeMail;
use App\Domain\Customer\Models\Customer;
use App\Domain\Messaging\Sms\LogSms;
use App\Domain\Messaging\Sms\SmsManager;
use App\Models\User;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;

use function Tests\Feature\seedPlatform;

beforeEach(function (): void {
    seedPlatform();
    Notification::fake();
    Http::fake(); // the password breach check
    $this->sms = app(SmsManager::class)->fake(new LogSms);
});

/** Codes are stored hashed, so tests read them from what was sent. */
function emailCode(string $email): string
{
    $code = null;
    Notification::assertSentTo(new AnonymousNotifiable, VerificationCodeMail::class, function (VerificationCodeMail $n, array $channels, AnonymousNotifiable $to) use ($email, &$code): bool {
        if (($to->routes['mail'] ?? null) !== $email) {
            return false;
        }
        preg_match('/\*\*(\d+)\*\*/', implode(' ', $n->toMail($to)->introLines), $m);
        $code = $m[1] ?? null;

        return true;
    });

    return (string) $code;
}

function registerCustomer(array $overrides = []): TestResponse
{
    return test()->postJson('/api/v1/auth/register', array_merge([
        'name' => 'Sarah Mitchell', 'email' => 'sarah@example.com',
        'password' => 'correct-horse-42', 'password_confirmation' => 'correct-horse-42',
        'phone_country' => 'GB', 'phone' => '07400 123456', 'accept_terms' => true,
    ], $overrides));
}

it('signs up, sends codes by email and SMS, and stores the phone in E.164', function (): void {
    registerCustomer()->assertCreated()->assertJsonPath('codes_sent_to', ['email', 'phone']);

    $user = User::query()->where('email', 'sarah@example.com')->firstOrFail();
    expect($user->phone)->toBe('+447400123456')
        ->and($user->phone_country)->toBe('GB')
        ->and($user->email_verified_at)->toBeNull()
        ->and($this->sms->sent[0]['to'])->toBe('+447400123456')
        ->and(VerificationCode::query()->count())->toBe(2);
});

it('makes the phone optional', function (): void {
    registerCustomer(['phone' => null, 'phone_country' => null])->assertCreated()->assertJsonPath('codes_sent_to', ['email']);
});

it('rejects a number that is not a valid mobile for the country', function (): void {
    registerCustomer(['phone' => '12345'])->assertUnprocessable()->assertJsonValidationErrors('phone');
});

it('verifies the email, links earlier bookings and returns an app token', function (): void {
    $existing = Customer::query()->create(['name' => 'S Mitchell', 'email' => 'sarah@example.com']);
    registerCustomer()->assertCreated();

    $this->postJson('/api/v1/auth/verify', ['email' => 'sarah@example.com', 'channel' => 'email', 'code' => emailCode('sarah@example.com'), 'device_name' => 'iPhone'])
        ->assertOk()->assertJsonPath('user.email_verified', true)->assertJsonStructure(['token']);

    expect($existing->refresh()->user_id)->toBe(User::query()->where('email', 'sarah@example.com')->value('id'));
});

it('does not link bookings or allow app sign-in before the email is verified', function (): void {
    $existing = Customer::query()->create(['name' => 'S Mitchell', 'email' => 'sarah@example.com']);
    registerCustomer()->assertCreated();

    expect($existing->refresh()->user_id)->toBeNull();
    $this->postJson('/api/v1/auth/token', ['email' => 'sarah@example.com', 'password' => 'correct-horse-42', 'device_name' => 'x'])
        ->assertForbidden()->assertJsonPath('verification_required', 'email');
});

it('limits wrong guesses and then needs a new code', function (): void {
    registerCustomer(['phone' => null, 'phone_country' => null])->assertCreated();

    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/auth/verify', ['email' => 'sarah@example.com', 'channel' => 'email', 'code' => '000000'])->assertUnprocessable();
    }
    $this->postJson('/api/v1/auth/verify', ['email' => 'sarah@example.com', 'channel' => 'email', 'code' => emailCode('sarah@example.com')])
        ->assertUnprocessable()->assertJsonPath('reason', 'expired');
});

it('makes people wait before asking for another code', function (): void {
    registerCustomer(['phone' => null, 'phone_country' => null])->assertCreated();

    $this->postJson('/api/v1/auth/resend', ['email' => 'sarah@example.com', 'channel' => 'email'])->assertStatus(429);
    $this->travel(61)->seconds();
    $this->postJson('/api/v1/auth/resend', ['email' => 'sarah@example.com', 'channel' => 'email'])->assertOk();
});

it('verifies the phone with its own code', function (): void {
    registerCustomer()->assertCreated();
    preg_match('/^(\d+)/', $this->sms->sent[0]['message'], $m);

    $this->postJson('/api/v1/auth/verify', ['email' => 'sarah@example.com', 'channel' => 'phone', 'code' => $m[1]])
        ->assertOk()->assertJsonPath('user.phone_verified', true);
});

it('resets a forgotten password with a code and signs out other devices', function (): void {
    registerCustomer(['phone' => null, 'phone_country' => null])->assertCreated();
    $user = User::query()->where('email', 'sarah@example.com')->firstOrFail();
    $user->createToken('old phone', ['customer']);
    $this->travel(2)->minutes();

    $this->postJson('/api/v1/auth/password/forgot', ['email' => 'sarah@example.com'])->assertOk();
    $this->postJson('/api/v1/auth/password/forgot', ['email' => 'nobody@example.com'])->assertOk(); // same answer

    $code = null;
    Notification::assertSentTo(new AnonymousNotifiable, VerificationCodeMail::class, function (VerificationCodeMail $n, array $c, AnonymousNotifiable $to) use (&$code): bool {
        preg_match('/\*\*(\d+)\*\*/', implode(' ', $n->toMail($to)->introLines), $m);
        $code = $m[1];

        return str_contains($n->toMail($to)->subject, 'password');
    });

    $this->postJson('/api/v1/auth/password/reset', ['email' => 'sarah@example.com', 'code' => $code, 'password' => 'new-password-77', 'password_confirmation' => 'new-password-77'])->assertOk();
    expect($user->tokens()->count())->toBe(0);
});
