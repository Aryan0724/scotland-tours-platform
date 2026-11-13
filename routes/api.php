<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookingController;
use App\Http\Controllers\Api\V1\CatalogueController;
use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\V1\ContentController;
use App\Http\Controllers\Api\V1\CustomerBookingController;
use App\Http\Controllers\Api\V1\DeviceTokenController;
use App\Http\Controllers\Api\V1\DriverAccountController;
use App\Http\Controllers\Api\V1\DriverJobController;
use App\Http\Controllers\Api\V1\LeadController;
use App\Http\Controllers\Api\V1\PlaceController;
use App\Http\Controllers\Api\V1\QuoteController;
use App\Http\Controllers\Api\V1\StripeWebhookController;
use App\Http\Controllers\Api\V1\TicketController;
use Illuminate\Broadcasting\BroadcastController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public API v1: website, customer app and driver app
|--------------------------------------------------------------------------
| Documented in docs/API.md. Prefixed /api/v1. Every route is rate limited.
*/

Route::prefix('v1')->name('api.v1.')->group(function (): void {
    // Website and customer app, no sign-in needed.
    Route::middleware('throttle:quotes')->group(function (): void {
        Route::get('catalogue', CatalogueController::class)->name('catalogue');
        Route::post('quotes', QuoteController::class)->name('quotes');
        Route::get('pages', [ContentController::class, 'pages'])->name('pages.index');
        Route::get('pages/{path}', [ContentController::class, 'page'])->where('path', '.*')->name('pages.show');
        Route::get('reviews', [ContentController::class, 'reviews'])->name('reviews');
        Route::get('legal/{document}', [ContentController::class, 'legal'])->name('legal');
    });

    Route::middleware('throttle:bookings')->group(function (): void {
        Route::post('bookings', [BookingController::class, 'store'])->name('bookings.store');
        Route::post('leads', LeadController::class)->name('leads.store');
    });

    Route::get('places', PlaceController::class)->middleware('throttle:quotes')->name('places');

    // Accounts: sign-up with a code by email (and SMS), sign-in, forgotten password.
    Route::middleware('throttle:auth')->prefix('auth')->name('auth.')->group(function (): void {
        Route::post('register', [AuthController::class, 'register'])->name('register');
        Route::post('verify', [AuthController::class, 'verify'])->name('verify');
        Route::post('resend', [AuthController::class, 'resend'])->name('resend');
        Route::post('token', [AuthController::class, 'token'])->name('token');
        Route::post('password/forgot', [AuthController::class, 'forgot'])->name('password.forgot');
        Route::post('password/reset', [AuthController::class, 'reset'])->name('password.reset');
    });

    // Manage my booking: needs the X-Manage-Token from lookup, or the owner's app token.
    Route::middleware('throttle:lookups')->group(function (): void {
        Route::post('bookings/lookup', [BookingController::class, 'lookup'])->name('bookings.lookup');
        Route::get('bookings/{reference}', [BookingController::class, 'show'])->name('bookings.show');
        Route::get('bookings/{reference}/cancellation', [BookingController::class, 'cancellationPreview'])->name('bookings.cancellation');
        Route::post('bookings/{reference}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::post('bookings/{reference}/change-requests', [BookingController::class, 'requestChange'])->name('bookings.change');
    });

    // Trip chat with the driver, for the booking's customer: their app token or the X-Manage-Token.
    Route::middleware('throttle:helpdesk')->group(function (): void {
        Route::get('bookings/{reference}/chat', [ChatController::class, 'bookingShow'])->name('bookings.chat.show');
        Route::post('bookings/{reference}/chat/messages', [ChatController::class, 'bookingSend'])->name('bookings.chat.send');
        Route::post('bookings/{reference}/chat/read', [ChatController::class, 'bookingRead'])->name('bookings.chat.read');
    });

    // Signed-in app users.
    Route::middleware(['auth:sanctum'])->group(function (): void {
        Route::delete('auth/token', [AuthController::class, 'logout'])->name('auth.logout');
        Route::get('me', [AuthController::class, 'me'])->name('me');
        Route::patch('me', [AuthController::class, 'updateMe'])->middleware('throttle:auth')->name('me.update');

        Route::middleware(['abilities:customer', 'throttle:lookups'])->group(function (): void {
            Route::get('me/bookings', CustomerBookingController::class)->name('me.bookings');
        });

        // Push notification device tokens: both customer and driver apps.
        Route::post('me/device-tokens', [DeviceTokenController::class, 'store'])->name('me.device-tokens.store');
        Route::delete('me/device-tokens', [DeviceTokenController::class, 'destroy'])->name('me.device-tokens.destroy');

        // Private Reverb channels (chats) for app tokens. Staff use the panel's /broadcasting/auth.
        Route::match(['get', 'post'], 'broadcasting/auth', [BroadcastController::class, 'authenticate'])
            ->middleware('throttle:helpdesk')->name('broadcasting.auth');

        // Chats with the office and trip chats, and support tickets: customers and drivers.
        Route::middleware(['ability:customer,driver', 'throttle:helpdesk'])->group(function (): void {
            Route::get('me/chats', [ChatController::class, 'index'])->name('me.chats.index');
            Route::post('me/chats', [ChatController::class, 'store'])->name('me.chats.store');
            Route::get('me/chats/{thread}', [ChatController::class, 'show'])->whereNumber('thread')->name('me.chats.show');
            Route::post('me/chats/{thread}/messages', [ChatController::class, 'send'])->whereNumber('thread')->name('me.chats.send');
            Route::post('me/chats/{thread}/read', [ChatController::class, 'read'])->whereNumber('thread')->name('me.chats.read');

            Route::get('me/tickets/categories', [TicketController::class, 'categories'])->name('me.tickets.categories');
            Route::get('me/tickets', [TicketController::class, 'index'])->name('me.tickets.index');
            Route::post('me/tickets', [TicketController::class, 'store'])->name('me.tickets.store');
            Route::get('me/tickets/{reference}', [TicketController::class, 'show'])->name('me.tickets.show');
            Route::post('me/tickets/{reference}/messages', [TicketController::class, 'reply'])->name('me.tickets.reply');
        });

        Route::middleware(['abilities:driver', 'throttle:driver'])->prefix('driver')->name('driver.')->group(function (): void {
            Route::get('jobs', [DriverJobController::class, 'index'])->name('jobs.index');
            Route::get('jobs/history', [DriverJobController::class, 'history'])->name('jobs.history');
            Route::post('jobs/{booking}/accept', [DriverJobController::class, 'accept'])->name('jobs.accept');
            Route::post('jobs/{booking}/decline', [DriverJobController::class, 'decline'])->name('jobs.decline');
            Route::post('jobs/{booking}/status', [DriverJobController::class, 'status'])->name('jobs.status');
            Route::post('location', [DriverAccountController::class, 'location'])->name('location');
            Route::get('earnings', [DriverAccountController::class, 'earnings'])->name('earnings');
            Route::get('jobs/{booking}/chat', [ChatController::class, 'jobShow'])->name('jobs.chat.show');
            Route::post('jobs/{booking}/chat/messages', [ChatController::class, 'jobSend'])->name('jobs.chat.send');
            Route::post('jobs/{booking}/chat/read', [ChatController::class, 'jobRead'])->name('jobs.chat.read');
        });
    });

    // Stripe → us. Signature-checked; not rate limited so retries always land.
    Route::post('webhooks/stripe', StripeWebhookController::class)->name('webhooks.stripe');
});
