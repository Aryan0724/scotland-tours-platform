<?php

declare(strict_types=1);

use App\Domain\Booking\Models\Booking;
use App\Domain\Documents\Support\DocumentPdf;
use App\Http\Controllers\Site\AccountController;
use App\Http\Controllers\Site\SeoController;
use App\Http\Controllers\Site\SiteController;
use Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess;
use Filament\Http\Middleware\Authenticate as FilamentAuthenticate;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Route;

/*
| Public website. Fixed pages (booking, manage, account) are here; every other page,
| including the home page, is built in Admin › Website › Pages and served by the
| page builder's fallback route (z3d0x/filament-fabricator).
*/

Route::name('site.')->group(function (): void {
    Route::get('book', [SiteController::class, 'book'])->name('book');
    Route::get('booking-confirmed', [SiteController::class, 'confirmed'])->name('confirmed');
    Route::get('manage', [SiteController::class, 'manage'])->name('manage');
    Route::get('enquiry', [SiteController::class, 'enquiry'])->name('enquiry');

    Route::middleware('guest')->group(function (): void {
        Route::get('account/register', [AccountController::class, 'showRegister'])->name('register');
        Route::post('account/register', [AccountController::class, 'register'])->middleware('throttle:auth');
        Route::get('account/login', [AccountController::class, 'showLogin'])->name('login');
        Route::post('account/login', [AccountController::class, 'login'])->middleware('throttle:auth');
        Route::get('account/forgot', [AccountController::class, 'showForgot'])->name('forgot');
        Route::post('account/forgot', [AccountController::class, 'forgot'])->middleware('throttle:auth');
        Route::get('account/reset', [AccountController::class, 'showReset'])->name('reset');
        Route::post('account/reset', [AccountController::class, 'reset'])->middleware('throttle:auth');
    });

    Route::middleware('auth')->group(function (): void {
        Route::get('account', [AccountController::class, 'show'])->name('account');
        Route::get('account/verify', [AccountController::class, 'showVerify'])->name('verify');
        Route::post('account/verify', [AccountController::class, 'verify'])->middleware('throttle:auth');
        Route::post('account/verify/resend', [AccountController::class, 'resend'])->middleware('throttle:auth')->name('verify.resend');
        Route::post('account/profile', [AccountController::class, 'updateProfile'])->middleware('throttle:auth')->name('profile');
        Route::post('account/logout', [AccountController::class, 'logout'])->name('logout');
    });
});

Route::middleware(['auth', FilamentAuthenticate::class])
    ->get('admin/bookings/{booking}/confirmation-pdf', function (Booking $booking, DocumentPdf $pdf): Response {
        abort_unless(auth()->user()?->can('view', $booking) ?? false, 403);
        abort_if($booking->isReturnLeg(), 404);

        return response($pdf->render($pdf->confirmation($booking)), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Booking '.$booking->reference.'.pdf"',
        ]);
    })
    ->name('admin.bookings.confirmation-pdf');

Route::get('sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [SeoController::class, 'robots'])->name('robots');

Route::get('swagger', fn () => view('swagger'))
    ->middleware(RestrictedDocsAccess::class)
    ->name('swagger');
Route::redirect('api/documentation', '/swagger');
