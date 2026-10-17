<?php

use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        /*
         * Where someone is sent when they are signed in and should not be, or
         * signed out and should not be. Both go through named routes: the
         * admin area sits at a path today and moves to an address of its own
         * later, and nothing should have to change here when it does.
         *
         * The Super Admin is the only account that can sign in so far, so the
         * admin screens are the only destinations there are. School staff and
         * guardians get their own when their sign-in screens are built.
         */
        $middleware->redirectTo(
            guests: fn () => route('admin.login'),
            users: fn () => route('admin.dashboard'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
