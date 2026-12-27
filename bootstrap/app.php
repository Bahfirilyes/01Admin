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
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // espace client (/espace) et admin ont chacun leur page de connexion
        $middleware->redirectGuestsTo(fn ($request) => $request->is('espace', 'espace/*') ? route('portal.login') : route('login'));
        $middleware->redirectUsersTo(fn ($request) => $request->is('espace', 'espace/*') ? route('portal.home') : route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
