<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
 * The component showcase is the design reference every SMS v2 screen is built
 * from: a workbench, not a feature. There is no authentication in the app yet
 * to gate it with, so the environment decides. The routes are simply not
 * registered outside development, which makes them an ordinary 404 on a live
 * site rather than a page sitting behind a guard that might be got around.
 */
if (! app()->isProduction()) {
    Route::get('/component-showcase', fn () => Inertia::render('ComponentShowcase'))
        ->name('component-showcase');

    // Nothing lives at the root yet, so send it to the showcase for now.
    Route::get('/', fn () => redirect()->route('component-showcase'))->name('home');
}
