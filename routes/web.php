<?php

use App\Http\Controllers\Admin\AuthenticatedSessionController as AdminAuthenticatedSessionController;
use App\Http\Controllers\Admin\SchoolController;
use App\Http\Controllers\Admin\SchoolInviteController;
use App\Http\Controllers\School\AuthenticatedSessionController as SchoolAuthenticatedSessionController;
use App\Http\Controllers\School\DashboardController as SchoolDashboardController;
use App\Http\Controllers\School\InvitationController;
use App\Http\Controllers\School\SetupController;
use App\Http\Middleware\EncryptHistoryWhenSecure;
use App\Http\Middleware\EnsureSchoolSetupIsComplete;
use App\Http\Middleware\EnsureUserBelongsToSchool;
use App\Http\Middleware\EnsureUserIsSuperAdmin;
use App\Http\Middleware\ResolveSchool;
use Illuminate\Http\Middleware\SetCacheHeaders;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
 * Every address in SMS v2 hangs off one base domain, and this is the only
 * file that knows how. Route::domain() matches on the host name alone and
 * never sees a port, so the port the base domain carries locally is stripped
 * here — but kept for link generation, which does need it.
 */
$baseDomain = (string) preg_replace('/:\d+$/', '', (string) config('schools.base_domain'));
$adminDomain = config('schools.admin_subdomain').'.'.$baseDomain;

/*
 * The Super Admin area, on an address of its own.
 *
 * Deliberately away from the addresses school staff sign in on: the account
 * that can reach every school should not be reachable from a page a school's
 * own people are used to seeing, where a copied or faked version would be
 * taken at face value.
 */
Route::domain($adminDomain)->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AdminAuthenticatedSessionController::class, 'create'])->name('login');
        /*
         * Named, even though nothing links to it: a route inside a named
         * group with no name of its own is registered under the group's
         * prefix alone, so a second one would collide with it.
         */
        Route::post('login', [AdminAuthenticatedSessionController::class, 'store'])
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
        // The school list is the Super Admin's landing screen: managing
        // schools is the whole of what this account is for.
        Route::get('/', [SchoolController::class, 'index'])->name('dashboard');
        Route::get('schools/create', [SchoolController::class, 'create'])->name('schools.create');
        Route::post('schools', [SchoolController::class, 'store'])->name('schools.store');
        Route::post('schools/{school}/invite', [SchoolInviteController::class, 'store'])
            ->name('schools.invite');
        Route::post('logout', [AdminAuthenticatedSessionController::class, 'destroy'])->name('logout');
    });
});

/*
 * The component showcase is the design reference every SMS v2 screen is built
 * from: a workbench, not a feature. There is no authentication for it to sit
 * behind, so the environment decides — the routes are simply not registered
 * outside development, which makes them an ordinary 404 on a live site rather
 * than a page behind a guard that might be got around.
 *
 * Pinned to the bare base domain so it cannot shadow a school's own "/".
 */
if (! app()->isProduction()) {
    Route::domain($baseDomain)->group(function () {
        Route::get('/component-showcase', fn () => Inertia::render('ComponentShowcase'))
            ->name('component-showcase');

        // Nothing lives at the bare root yet, so send it to the showcase.
        Route::get('/', fn () => redirect()->route('component-showcase'))->name('home');
    });
}

/*
 * A school, on its own address.
 *
 * Registered without a domain constraint on purpose. A wildcard pattern such
 * as "{subdomain}.{$baseDomain}" would hand the subdomain to every controller
 * in the group as its first argument, quietly displacing the arguments those
 * methods actually declare. Instead ResolveSchool reads the host itself and
 * 404s anything that is not a school — which also catches the Super Admin's
 * address and the bare root, since neither belongs to a school. Registered
 * last so the two groups above win on the addresses that are theirs.
 */
Route::middleware(ResolveSchool::class)->name('school.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [SchoolAuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('login', [SchoolAuthenticatedSessionController::class, 'store'])->name('login.store');

        // The link from the invite email. Not behind "guest" by accident:
        // accepting one signs the new account in, which nobody already
        // signed in should be doing.
        Route::get('invite/{token}', [InvitationController::class, 'show'])->name('invitation');
        Route::post('invite/{token}', [InvitationController::class, 'store'])->name('invitation.store');
    });

    Route::middleware([
        'auth',
        EnsureUserBelongsToSchool::class,
        SetCacheHeaders::using(['no_store' => true, 'no_cache' => true, 'private' => true]),
        EncryptHistoryWhenSecure::class,
    ])->group(function () {
        // Outside the setup check, or it would redirect to itself forever.
        Route::get('setup', SetupController::class)->name('setup');
        Route::post('logout', [SchoolAuthenticatedSessionController::class, 'destroy'])->name('logout');

        Route::middleware(EnsureSchoolSetupIsComplete::class)->group(function () {
            Route::get('/', SchoolDashboardController::class)->name('dashboard');
        });
    });
});
