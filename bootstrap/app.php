<?php

use App\Http\Controllers\HealthController;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Outside the web group: sessions live in the database, and this must
        // still answer when the database does not.
        then: fn () => Route::get('health', HealthController::class)->name('health'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The host ends TLS at its own proxy, so read the scheme and client from its headers.
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [EnsureUserIsActive::class]);
        $middleware->api(prepend: [ForceJsonResponse::class]);
        $middleware->alias(['role' => EnsureUserHasRole::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Sends unhandled errors to Sentry. Does nothing without SENTRY_LARAVEL_DSN.
        Integration::handles($exceptions);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
