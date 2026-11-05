<?php

declare(strict_types=1);

use App\Domain\Auth\Notifications\VerificationCodeMail;
use App\Domain\Messaging\Sms\SmsManager;
use App\Models\User;
use App\Support\Auth\Role;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

use function Tests\Feature\seedWebsite;
use function Tests\Feature\staff;

beforeEach(function (): void {
    seedWebsite();
    Notification::fake();
    Http::fake();
    app(SmsManager::class)->fake();
});

it('signs up on the website, verifies the email and shows My trips', function (): void {
    $this->post('/account/register', [
        'name' => 'James Carter', 'email' => 'james@example.com', 'phone_country' => 'GB', 'phone' => '07700 900123',
        'password' => 'correct-horse-42', 'password_confirmation' => 'correct-horse-42', 'accept_terms' => '1',
    ])->assertRedirect('/account/verify');

    $this->assertAuthenticated();
    expect(User::query()->where('email', 'james@example.com')->value('phone'))->toBe('+447700900123');

    $code = null;
    Notification::assertSentTo(new AnonymousNotifiable, VerificationCodeMail::class, function ($n, $c, $to) use (&$code): bool {
        preg_match('/\*\*(\d+)\*\*/', implode(' ', $n->toMail($to)->introLines), $m);
        $code = $m[1];

        return true;
    });

    $this->post('/account/verify', ['channel' => 'email', 'code' => $code])->assertRedirect('/account/verify'); // phone still to confirm
    $this->get('/account')->assertOk()->assertSee('My trips');
});

it('keeps staff out of the customer account area', function (): void {
    staff(Role::BookingAgent);

    $this->post('/account/login', ['email' => 'booking_agent@test.local', 'password' => 'password'])->assertSessionHasErrors('email');
    $this->assertGuest();
});
