<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\LoginRequest;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Signing a member of a school's staff in and out, on that school's address.
 *
 * Every route here is reached only through the school's own address, so the
 * named routes below generate links on whichever school the person is
 * actually on. Nothing writes a host out by hand.
 */
class AuthenticatedSessionController extends Controller
{
    public function create(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return Inertia::render('School/Login', [
            'schoolName' => $school->name,
            'logoUrl' => $school->logoUrl(),
            'submitUrl' => route('school.login'),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('school.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        /*
         * Throws away the pages the browser kept, so Back cannot replay a
         * signed-in screen. See the Super Admin's sign-out for the full why.
         */
        Inertia::clearHistory();

        return redirect()->route('school.login');
    }
}
