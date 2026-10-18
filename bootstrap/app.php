<?php

use App\Http\Middleware\ApplyTheme;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [SetLocale::class, ApplyTheme::class]);
        $middleware->alias(['admin' => EnsureAdmin::class]);
        // Guests come back to the page they wanted (custom order form, checkout …) after signing in.
        $middleware->redirectGuestsTo(fn ($request) => route('login', $request->isMethod('GET') ? ['next' => $request->fullUrl()] : []));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
