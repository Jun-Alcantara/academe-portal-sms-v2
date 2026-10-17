<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Signing a Super Admin in and out.
 *
 * Every redirect here goes through a named route rather than a written-out
 * address. The sign-in page lives at a path for now and moves to an address
 * of its own once school addresses exist; named routes are what keep that a
 * routing change instead of a hunt through the codebase.
 */
class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        /*
         * The screen is handed the address to post to rather than building
         * one. There is no route helper on the front end, so a page that
         * wrote its own address would be the one place the move to a separate
         * address could not reach.
         */
        return Inertia::render('Admin/Login', [
            'submitUrl' => route('admin.login'),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        /*
         * A new session id after signing in, so a session id an attacker
         * planted in the browser beforehand is not the one that ends up
         * carrying the new login.
         */
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        /*
         * Throws away the pages the browser kept. Telling the browser not to
         * store the dashboard is not enough on its own: the pages here are
         * swapped in without a reload, so Back replays what the browser is
         * already holding and never asks the server at all. Without this the
         * dashboard comes back on screen after signing out.
         */
        Inertia::clearHistory();

        return redirect()->route('admin.login');
    }
}
