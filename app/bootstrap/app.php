<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Load test routes only in testing/local environment
            if (app()->environment('testing', 'local')) {
                require __DIR__.'/../routes/test.php';
            }
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/');
        $middleware->redirectUsersTo('/dashboard');

        // Enable stateful API for Sanctum session-based authentication
        $middleware->statefulApi();

        // Register middleware aliases
        $middleware->alias([
            'guest.birthdate' => \App\Http\Middleware\EnsureBirthDateNotSet::class,
            'verified.birthdate' => \App\Http\Middleware\EnsureBirthDateSet::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
