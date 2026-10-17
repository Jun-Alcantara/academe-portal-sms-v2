<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\AcceptInvitationRequest;
use App\Models\School;
use App\Models\SchoolInvite;
use App\Models\User;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

/**
 * Accepting a school admin's invite: the screen the emailed link opens, and
 * the account it creates.
 *
 * Both halves look the invite up the same way, through SchoolInvite, which
 * only ever returns one that is outstanding and in date. A used or expired
 * link therefore fails in one place and gets one clear message, rather than
 * being caught by whatever happens to break first further in.
 */
class InvitationController extends Controller
{
    public function show(string $token): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $invite = SchoolInvite::findByToken($school, $token);

        return Inertia::render('School/Invitation', [
            'schoolName' => $school->name,
            'logoUrl' => $school->logoUrl(),
            /*
             * An invite that cannot be used still renders this screen, with
             * a plain explanation instead of the form. An error page would
             * leave the person with nothing to act on.
             */
            'email' => $invite?->email,
            'valid' => $invite !== null,
            'submitUrl' => route('school.invitation.store', $token),
            'loginUrl' => route('school.login'),
        ]);
    }

    public function store(AcceptInvitationRequest $request, string $token): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $invite = SchoolInvite::findByToken($school, $token);

        abort_if($invite === null, 410, 'This invitation is no longer valid.');

        $user = DB::transaction(function () use ($request, $school, $invite) {
            $user = User::create([
                'name' => $request->validated('name'),
                'email' => $invite->email,
                'password' => $request->validated('password'),
                'school_id' => $school->id,
            ]);

            $user->assignRole($this->schoolAdminRole());

            /*
             * Marking it accepted is what stops the link working a second
             * time. Inside the transaction so a failure part-way through
             * cannot burn the invite without creating the account.
             */
            $invite->update(['accepted_at' => now()]);

            /*
             * Any other link this school still has out is revoked with it.
             * The account exists on that email now, so a second link could
             * only lead to a page that cannot create anything — and the
             * person following it would be the one to find that out.
             */
            $school->invites()->outstanding()->update(['revoked_at' => now()]);

            return $user;
        });

        Auth::login($user);

        /*
         * A fresh session id now that this browser is signed in, so a session
         * id planted beforehand is not the one carrying the new login.
         */
        $request->session()->regenerate();

        return redirect()->route('school.setup');
    }

    /**
     * The school's own School Admin role, made on first use.
     *
     * Roles are scoped to a team and the team is the school, so each school
     * gets its own row — Spatie reads the team id that ResolveSchool set for
     * this request, which is why no school is passed in. The role carries no
     * ticked permissions: School Admin holds everything through the bypass in
     * AppServiceProvider, which is what keeps it from going stale as features
     * add permissions of their own.
     */
    private function schoolAdminRole(): Role
    {
        return Role::findOrCreate(School::ADMIN_ROLE, 'web');
    }
}
