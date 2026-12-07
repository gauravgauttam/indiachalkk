<?php

use App\Http\Middleware\AdminOnly;
use App\Http\Middleware\LegacyRedirects;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Global (runs before routing) so old WordPress URLs like /category/blog/
        // redirect even though no route matches them, and every 404 gets logged.
        $middleware->prepend(LegacyRedirects::class);
        $middleware->append(SecurityHeaders::class);
        // Payment gateways post to these without our CSRF token; each one verifies its own signature instead.
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
        $middleware->alias(['admin' => AdminOnly::class]);
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
