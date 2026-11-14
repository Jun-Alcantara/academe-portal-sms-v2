<?php

namespace App\Http\Controllers\School;

use App\Enums\StaffAction;
use App\Http\Controllers\Controller;
use App\Models\StaffEvent;
use App\Models\User;
use App\Staff\Impersonation;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The school's end of the Super Admin signing in as someone: using the
 * one-time link, and going back to the Super Admin's area afterwards.
 *
 * While it lasts the Super Admin is that person in every way, so anything
 * saved shows under their name. The history records that it happened.
 */
class ImpersonationController extends Controller
{
    public function __construct(private Impersonation $impersonation) {}

    public function start(Request $request, string $token): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $redeemed = $this->impersonation->redeem($token, $school);

        abort_if($redeemed === null, 403, 'This link has expired or has already been used. Go back and try again.');

        ['impersonator' => $impersonator, 'user' => $user] = $redeemed;

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(Impersonation::SESSION_KEY, $impersonator->id);

        StaffEvent::record($user, StaffAction::SignedInAs, $impersonator);

        return redirect()->route('school.dashboard');
    }

    public function stop(Request $request): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $impersonator = User::find($request->session()->get(Impersonation::SESSION_KEY));

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        /*
         * Where one session covers every address (production), signing in as
         * the person replaced the Super Admin's own sign-in, so it is put
         * back. Where each address has its own session (locally), the Super
         * Admin's address never lost it, and signing them in here would only
         * leave a Super Admin on a school address that refuses them.
         */
        // filled(), not !== null: an empty SESSION_DOMAIN= in .env arrives as "".
        if (filled(config('session.domain')) && $impersonator?->isSuperAdmin()) {
            Auth::login($impersonator);
            $request->session()->regenerate();
        }

        return Inertia::location(route('admin.schools.show', $school));
    }
}
