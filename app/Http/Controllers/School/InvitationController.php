<?php

namespace App\Http\Controllers\School;

use App\Enums\StaffAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\AcceptInvitationRequest;
use App\Models\School;
use App\Models\SchoolInvite;
use App\Models\StaffEvent;
use App\Models\User;
use App\Staff\SchoolRoles;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Accepting an invite: the screen the emailed link opens, and what accepting
 * it does: make the school admin's account, or finish a staff member's.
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
            // A staff member's name was typed by whoever invited them; it is
            // offered back so they only have to fix it if it is wrong.
            'name' => $invite?->user?->name ?? '',
            'valid' => $invite !== null,
            // A guardian has nowhere to sign in to yet, so their screen offers no way there.
            'guardian' => $invite?->isForGuardian() ?? false,
            'submitUrl' => route('school.invitation.store', $token),
            'loginUrl' => route('school.login'),
        ]);
    }

    public function store(AcceptInvitationRequest $request, string $token): RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $invite = SchoolInvite::findByToken($school, $token);

        abort_if($invite === null, 410, 'This invitation is no longer valid.');

        /*
         * A guardian is not signed in afterwards. Their own screens are
         * still to come, and none of the school's are theirs to open.
         */
        if ($invite->isForGuardian()) {
            DB::transaction(fn () => $this->acceptGuardianInvite($request, $invite));

            return redirect()->route('school.invitation.ready');
        }

        $user = DB::transaction(fn () => $invite->user_id === null
            ? $this->acceptSchoolAdminInvite($request, $school, $invite)
            : $this->acceptStaffInvite($request, $invite));

        Auth::login($user);

        /*
         * A fresh session id now that this browser is signed in, so a session
         * id planted beforehand is not the one carrying the new login.
         */
        $request->session()->regenerate();

        // A school still being set up sends everyone to setup on its own, so
        // the dashboard is the right address for both kinds of invite.
        return redirect()->route($invite->user_id === null ? 'school.setup' : 'school.dashboard');
    }

    /**
     * The school admin's invite makes its account here, and gives it the
     * School Admin role.
     */
    private function acceptSchoolAdminInvite(AcceptInvitationRequest $request, School $school, SchoolInvite $invite): User
    {
        $user = User::create([
            'name' => $request->validated('name'),
            'email' => $invite->email,
            'password' => $request->validated('password'),
            'school_id' => $school->id,
        ]);

        $user->assignRole(app(SchoolRoles::class)->adminRole($school));

        /*
         * Marking it accepted is what stops the link working a second time.
         * Inside the transaction so a failure part-way through cannot burn
         * the invite without creating the account.
         */
        $invite->update(['accepted_at' => now()]);

        /*
         * Any other school admin link still out is revoked with it. The
         * account exists on that email now, so a second link could only lead
         * to a page that cannot create anything, and the person following it
         * would be the one to find that out. Staff invites are not touched.
         */
        $school->invites()->forSchoolAdmin()->outstanding()->update(['revoked_at' => now()]);

        return $user;
    }

    /**
     * A staff invite is for an account that already exists, roles and all.
     * Accepting it is the person choosing their password and, if whoever
     * invited them spelt it wrong, correcting their own name.
     */
    private function acceptStaffInvite(AcceptInvitationRequest $request, SchoolInvite $invite): User
    {
        $user = $invite->user;

        $user->update([
            'name' => $request->validated('name'),
            'password' => $request->validated('password'),
        ]);

        $invite->update(['accepted_at' => now()]);

        $user->invites()->outstanding()->update(['revoked_at' => now()]);

        StaffEvent::record($user, StaffAction::Joined, $user);

        return $user;
    }

    /**
     * A guardian's invite is for the account approving their child made.
     * Accepting it is choosing their password, and correcting their name if
     * the form had it wrong.
     *
     * Every other link they were sent stops working, from any school: the
     * account is set up now, and they all led to it.
     */
    private function acceptGuardianInvite(AcceptInvitationRequest $request, SchoolInvite $invite): void
    {
        $guardian = $invite->user;

        $guardian->update([
            'name' => $request->validated('name'),
            'password' => $request->validated('password'),
        ]);

        $invite->update(['accepted_at' => now()]);

        SchoolInvite::query()
            ->withoutGlobalScopes()
            ->where('user_id', $guardian->id)
            ->outstanding()
            ->update(['revoked_at' => now()]);
    }

    /**
     * Where a guardian lands once their password is set.
     */
    public function ready(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return Inertia::render('School/InvitationReady', [
            'schoolName' => $school->name,
            'logoUrl' => $school->logoUrl(),
        ]);
    }
}
