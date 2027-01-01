<?php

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
        // Cashfree and the "unsubscribe" button of mail apps cannot send our form token; their signature is checked instead.
        $middleware->validateCsrfTokens(except: ['payments/cashfree/webhook', 'alerts/*/off']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
