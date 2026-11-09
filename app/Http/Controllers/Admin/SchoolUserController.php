<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SetSchoolUserPasswordRequest;
use App\Http\Requests\Admin\StoreSchoolUserRequest;
use App\Mail\StaffInvitation;
use App\Models\School;
use App\Models\SchoolInvite;
use App\Models\StaffEvent;
use App\Models\User;
use App\Staff\SchoolRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Spatie\Permission\Models\Role;

/**
 * The Super Admin looking after a school's people from outside it: adding
 * someone with their roles, and setting a new password for someone who has
 * already joined.
 *
 * The Super Admin sits above every school, so none of the school's own rules
 * about who may give which role apply here.
 */
class SchoolUserController extends Controller
{
    public function __construct(private SchoolRoles $schoolRoles) {}

    /**
     * Add someone to the school. Like a school's own invite, they get an
     * email and choose their own password from the link in it.
     */
    public function store(StoreSchoolUserRequest $request, School $school): RedirectResponse
    {
        $actor = $request->user();

        $roles = Role::query()
            ->where('school_id', $school->id)
            ->whereIn('id', $request->validated('roles'))
            ->get();

        [$user, $token] = $this->schoolRoles->asSchool($school, fn () => DB::transaction(function () use ($request, $school, $actor, $roles) {
            $user = User::create([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'school_id' => $school->id,
            ]);

            $user->syncRoles($roles);

            [, $token] = SchoolInvite::issueForStaff($user);

            StaffEvent::record($user, StaffAction::Invited, $actor, [
                'email' => $user->email,
                'roles' => $roles->pluck('name')->sort()->values()->all(),
            ]);

            return [$user, $token];
        }));

        Mail::to($user->email)->send(new StaffInvitation($user, $token, $actor->name));

        return back()->with('status', "{$user->name} has been added and an invite sent to {$user->email}.");
    }

    /**
     * Replace the password of someone who has already joined. The password
     * itself is never recorded, only that it was set and by whom.
     */
    public function password(SetSchoolUserPasswordRequest $request, School $school, User $user): RedirectResponse
    {
        abort_if($user->hasNotJoined(), 409, 'They have not joined yet. They choose their own password from their invite.');

        DB::transaction(function () use ($request, $user) {
            $user->update(['password' => $request->validated('password')]);

            StaffEvent::record($user, StaffAction::PasswordSet, $request->user());
        });

        return back()->with('status', "A new password has been set for {$user->name}.");
    }
}
