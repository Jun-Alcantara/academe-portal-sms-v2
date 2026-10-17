<?php

namespace App\Http\Controllers\School\Staff;

use App\Enums\Permission;
use App\Enums\StaffAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Staff\UpdateStaffRolesRequest;
use App\Mail\StaffInvitation;
use App\Models\School;
use App\Models\SchoolInvite;
use App\Models\StaffEvent;
use App\Models\User;
use App\Staff\StaffRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * What a staff member can get into: their roles, their invite, and whether
 * their account is switched on at all.
 *
 * Staff are never deleted — there is no action here that does it. Their name
 * stays on everything they did, and a deactivated account can come back.
 */
class StaffAccessController extends Controller
{
    public function __construct(private StaffRules $rules) {}

    public function roles(UpdateStaffRolesRequest $request, User $staff): RedirectResponse
    {
        $actor = $request->user();
        $this->rules->ensureCanManage($actor, $staff);

        $wanted = $this->rules->rolesToGrant($actor, $request->validated('roles'));
        $current = $staff->roles()->with('permissions')->get();

        /*
         * Taking a role away is held to the same rule as giving it: someone
         * who could not have given it cannot remove it either.
         */
        $removed = $current->diff($wanted);
        $this->rules->rolesToGrant($actor, $removed->modelKeys());

        if ($this->rules->isLastActiveAdmin($staff) && ! $wanted->contains('name', School::ADMIN_ROLE)) {
            throw ValidationException::withMessages([
                'roles' => 'This is the only School Admin who can sign in. Make someone else a School Admin first.',
            ]);
        }

        $before = $current->pluck('name')->sort()->values()->all();
        $after = $wanted->pluck('name')->sort()->values()->all();

        if ($before === $after) {
            return back();
        }

        DB::transaction(function () use ($staff, $actor, $wanted, $before, $after) {
            $staff->syncRoles($wanted);

            StaffEvent::record($staff, StaffAction::RolesChanged, $actor, ['from' => $before, 'to' => $after]);
        });

        /*
         * Someone who has just taken Manage staff away from themselves can no
         * longer open the page they were on, so sending them back to it would
         * only show a refusal.
         */
        if ($actor->is($staff) && ! $actor->fresh()->can(Permission::ManageStaff->value)) {
            return redirect()->route('school.dashboard')
                ->with('status', 'Your roles have been saved. You no longer manage staff.');
        }

        return back()->with('status', 'Their roles have been saved.');
    }

    public function resend(Request $request, User $staff): RedirectResponse
    {
        $actor = $request->user();
        $this->rules->ensureCanManage($actor, $staff);

        abort_unless($staff->hasNotJoined() && ! $staff->isDeactivated(), 409, 'There is no invite to resend.');

        [, $token] = DB::transaction(function () use ($staff, $actor) {
            $issued = SchoolInvite::issueForStaff($staff);

            StaffEvent::record($staff, StaffAction::InviteResent, $actor, ['email' => $staff->email]);

            return $issued;
        });

        Mail::to($staff->email)->send(new StaffInvitation($staff, $token, $actor->name));

        return back()->with('status', "A new invite has been sent to {$staff->email}. The old link no longer works.");
    }

    public function deactivate(Request $request, User $staff): RedirectResponse
    {
        $actor = $request->user();

        abort_unless($this->rules->canDeactivate($actor, $staff), 403, match (true) {
            $actor->is($staff) => 'You cannot deactivate your own account.',
            $this->rules->isLastActiveAdmin($staff) => 'This is the only School Admin who can sign in.',
            default => 'Only a School Admin can deactivate someone who can do things you cannot.',
        });

        DB::transaction(function () use ($staff, $actor) {
            $staff->update(['deactivated_at' => now()]);

            // A link left out there would let them back in by the side door.
            $staff->invites()->outstanding()->update(['revoked_at' => now()]);

            StaffEvent::record($staff, StaffAction::Deactivated, $actor);
        });

        return back()->with('status', "{$staff->name} has been deactivated and can no longer sign in.");
    }

    public function reactivate(Request $request, User $staff): RedirectResponse
    {
        $actor = $request->user();
        $this->rules->ensureCanManage($actor, $staff);

        abort_unless($staff->isDeactivated(), 409, 'This account is already active.');

        DB::transaction(function () use ($staff, $actor) {
            $staff->update(['deactivated_at' => null]);

            StaffEvent::record($staff, StaffAction::Reactivated, $actor);
        });

        return back()->with('status', $staff->hasNotJoined()
            ? "{$staff->name} has been reactivated. Resend their invite so they can set a password."
            : "{$staff->name} has been reactivated and can sign in again.");
    }
}
