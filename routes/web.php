<?php

use App\Http\Controllers\Admin\AuthenticatedSessionController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Middleware\EncryptHistoryWhenSecure;
use App\Http\Middleware\EnsureUserIsSuperAdmin;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
 * The Super Admin area.
 *
 * It sits at /admin for now. The agreed live design gives it an address of
 * its own, away from the addresses school staff sign in on, and that move
 * belongs to the work that introduces school addresses. Keeping it to one
 * named group is what makes the move a change to these few lines rather than
 * a hunt through the codebase — so nothing below, and nothing it renders,
 * may depend on which address was typed.
 */
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
        /*
         * Named, even though nothing links to it: a route inside a named
         * group with no name of its own is registered under the group's
         * prefix alone, so a second one would collide with it.
         */
        Route::post('login', [AuthenticatedSessionController::class, 'store'])
            ->name('login.store');
    });

    Route::middleware([
        'auth',
        EnsureUserIsSuperAdmin::class,
        /*
         * Three things together keep a signed-out dashboard off the screen.
         * The headers stop the browser storing the page; the middleware below
         * scrambles the copy the browser keeps for Back; and signing out
         * throws away the key, so those copies can no longer be read. Each
         * one on its own leaves a way for the dashboard to come back.
         */
        SetCacheHeaders::using(['no_store' => true, 'no_cache' => true, 'private' => true]),
        EncryptHistoryWhenSecure::class,
    ])->group(function () {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    });
});

/*
 * The component showcase is the design reference every SMS v2 screen is built
 * from: a workbench, not a feature. There is no authentication for it to sit
 * behind — the Super Admin sign-in above guards the admin area, not this —
 * so the environment decides. The routes are simply not registered outside
 * development, which makes them an ordinary 404 on a live site rather than a
 * page sitting behind a guard that might be got around.
 */
if (! app()->isProduction()) {
    Route::get('/component-showcase', fn () => Inertia::render('ComponentShowcase'))
        ->name('component-showcase');

    // Nothing lives at the root yet, so send it to the showcase for now.
    Route::get('/', fn () => redirect()->route('component-showcase'))->name('home');
}
