<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render (and most hosts) terminate HTTPS at a proxy; trust it so URLs are generated as https.
        $middleware->trustProxies(at: '*');
        $middleware->append(\App\Http\Middleware\ReleaseExpiredHolds::class);
        $middleware->alias(['admin' => \App\Http\Middleware\EnsureAdmin::class]);
        // Payment providers post server-to-server without a CSRF token; they are verified by signature instead.
        $middleware->validateCsrfTokens(except: ['payments/notify/*']);
        $middleware->redirectGuestsTo(fn ($request) => $request->is('admin*') ? route('admin.login') : route('signin', ['next' => $request->fullUrl()]));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
