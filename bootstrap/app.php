<?php

declare(strict_types=1);

use App\Domain\Auth\Exceptions\VerificationFailed;
use App\Domain\Booking\Exceptions\BookingRuleViolation;
use App\Domain\Helpdesk\Exceptions\HelpdeskRuleViolation;
use App\Domain\Pricing\Engine\Exceptions\UnquotableJourney;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The website calls the API from the same domain with the visitor's session (Sanctum's
        // first-party mode, CSRF-protected); the apps use bearer tokens instead.
        $middleware->statefulApi();

        // Website account pages (the admin panel has its own sign-in).
        $middleware->redirectGuestsTo(fn () => route('site.login'));
        $middleware->redirectUsersTo(fn () => route('site.account'));

        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
        ]);

        // Baseline security headers on both the website/admin (HTML) and the API.
        $middleware->web(append: [SecurityHeaders::class]);
        $middleware->api(append: [SecurityHeaders::class]);

        // Behind a load balancer the client IP (used for rate limits and the audit log)
        // comes from X-Forwarded-For. Set TRUSTED_PROXIES to the balancer's addresses.
        $middleware->trustProxies(at: array_filter(explode(',', (string) env('TRUSTED_PROXIES', ''))) ?: null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (BookingRuleViolation $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
        });

        $exceptions->render(function (UnquotableJourney $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
        });

        $exceptions->render(function (VerificationFailed $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                    'reason' => $e->reason,
                ], 422);
            }
        });

        $exceptions->render(function (HelpdeskRuleViolation $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }
        });
    })->create();
