<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Puts the dashboard's "Getting started" list away, or brings it back.
 *
 * For the person asking only. A school can have more than one School Admin,
 * and one of them tidying the list away must not take it from another who
 * still wants it. Kept on the account rather than in the browser, so it
 * stays put after signing out and in again, or on another device.
 *
 * Nothing about the school changes either way: hiding the list ticks
 * nothing, and bringing it back shows exactly where things stand.
 */
class GettingStartedController extends Controller
{
    public function hide(Request $request): RedirectResponse
    {
        $request->user()->update(['getting_started_hidden_at' => now()]);

        return redirect()->route('school.dashboard')
            ->with('status', 'Getting started is hidden. You can bring it back from the dashboard.');
    }

    public function show(Request $request): RedirectResponse
    {
        $request->user()->update(['getting_started_hidden_at' => null]);

        return redirect()->route('school.dashboard')->with('status', 'Getting started is back.');
    }
}
