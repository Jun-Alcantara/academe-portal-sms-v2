<?php

use App\Http\Middleware\EnsureSetupStepIsOpen;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ResolveSchool;
use App\Tenancy\CurrentSchool;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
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
         * Aliased because it takes the step it guards as an argument, and
         * naming that argument next to the route is what keeps the guard and
         * the screen it guards from drifting apart.
         */
        $middleware->alias(['setup.step' => EnsureSetupStepIsOpen::class]);

        /*
         * ResolveSchool has to run before anything that reads the current
         * school, and `auth` is one of those: when it turns a signed-out
         * person away it asks, through the redirect below, which school they
         * were trying to reach. Laravel sorts prioritised middleware ahead of
         * unprioritised ones, so without this `auth` would run first, find no
         * school, and send every school's visitors to the Super Admin's
         * sign-in page.
         *
         * Named by the contract, not by Laravel's Authenticate class: the
         * priority list is written in contracts, and a concrete class name
         * is simply not found in it — the call then does nothing at all, and
         * silently, which is a quiet way to lose an afternoon.
         */
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: ResolveSchool::class,
        );

        /*
         * Where someone is sent when they are signed in and should not be, or
         * signed out and should not be.
         *
         * Which address the request came in on decides. ResolveSchool has
         * already run by this point on a school's address, so the current
         * school being set is exactly the question "is this a school?" —
         * asked once, in one place, rather than re-parsed from the host here.
         *
         * Both go through named routes, and the school ones carry no domain,
         * so they generate links on whichever school the person is actually
         * on. Guardians get their own destinations when their sign-in exists.
         */
        $middleware->redirectTo(
            guests: fn () => app(CurrentSchool::class)->isSet()
                ? route('school.login')
                : route('admin.login'),
            users: fn () => app(CurrentSchool::class)->isSet()
                ? route('school.dashboard')
                : route('admin.dashboard'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
