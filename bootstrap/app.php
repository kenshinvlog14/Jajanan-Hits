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
<<<<<<< HEAD
    ->withMiddleware(function (Middleware $middleware) {
        //
=======
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            'login',
            'register',
            'admin/login',
            'auth/google/*',
            'order/cash',
            'doku/*',
        ]);
>>>>>>> 299d570 (Migrasi payment gateway ke Midtrans Production)
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();