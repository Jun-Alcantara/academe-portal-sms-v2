<?php

namespace App\Http\Controllers\School\Staff;

use App\Enums\StaffAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Staff\InviteStaffRequest;
use App\Http\Requests\School\Staff\UpdateStaffRequest;
use App\Mail\StaffInvitation;
use App\Models\SchoolInvite;
use App\Models\StaffEvent;
use App\Models\User;
use App\Staff\StaffPresenter;
use App\Staff\StaffRules;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A school's staff: the list, inviting someone, and one person's page with
 * their details.
 *
 * Reached with Manage staff. Who can be given which role, and whose details
 * can be changed, is decided by StaffRules on every action, not by what the
 * screen chose to show.
 */
class StaffController extends Controller
{
    public function __construct(
        private StaffRules $rules,
        private StaffPresenter $presenter,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());

        $staff = app(CurrentSchool::class)->getOrFail()
            ->users()
            ->when($search !== '', fn ($query) => $query->matching($search))
            ->with('roles')
            ->withExists(['invites as has_live_invite' => fn ($query) => $query->outstanding()])
            ->orderBy('name')
            ->get()
            ->map(fn (User $user) => $this->presenter->row($user));

        return Inertia::render('School/Staff/Index', [
            'staff' => $staff,
            'search' => $search,
            'listUrl' => route('school.staff'),
            'inviteUrl' => route('school.staff.create'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('School/Staff/Invite', [
            'roles' => $this->presenter->roleChoices(request()->user()),
            'submitUrl' => route('school.staff.store'),
            'backUrl' => route('school.staff'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function store(InviteStaffRequest $request): RedirectResponse
    {
        $actor = $request->user();
        $roles = $this->rules->rolesToGrant($actor, $request->validated('roles'));

        [$staff, $token] = DB::transaction(function () use ($request, $actor, $roles) {
            $staff = User::create([
                'name' => $request->validated('name'),
                'email' => $request->validated('email'),
                'school_id' => $actor->school_id,
            ]);

            $staff->syncRoles($roles);

            [, $token] = SchoolInvite::issueForStaff($staff);

            StaffEvent::record($staff, StaffAction::Invited, $actor, [
                'email' => $staff->email,
                'roles' => $roles->pluck('name')->sort()->values()->all(),
            ]);

            return [$staff, $token];
        });

        Mail::to($staff->email)->send(new StaffInvitation($staff, $token, $actor->name));

        return redirect()
            ->route('school.staff.show', $staff)
            ->with('status', "An invite has been sent to {$staff->email}.");
    }

    public function show(User $staff): Response
    {
        $actor = request()->user();

        return Inertia::render('School/Staff/Show', [
            'staff' => $this->presenter->row($staff),
            'roles' => $this->presenter->roleChoices($actor),
            'history' => $this->presenter->history($staff),
            'can' => [
                'manage' => $this->rules->canManage($actor, $staff),
                'deactivate' => $this->rules->canDeactivate($actor, $staff),
                'reactivate' => $staff->isDeactivated() && $this->rules->canManage($actor, $staff),
                'resend' => $staff->hasNotJoined() && ! $staff->isDeactivated() && $this->rules->canManage($actor, $staff),
            ],
            'updateUrl' => route('school.staff.update', $staff),
            'avatarUrl' => route('school.staff.avatar', $staff),
            'avatarRemoveUrl' => route('school.staff.avatar.remove', $staff),
            'rolesUrl' => route('school.staff.roles', $staff),
            'resendUrl' => route('school.staff.resend', $staff),
            'deactivateUrl' => route('school.staff.deactivate', $staff),
            'reactivateUrl' => route('school.staff.reactivate', $staff),
            'backUrl' => route('school.staff'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /**
     * Change a staff member's name, or (before they have joined) their
     * email. A new email gets a new link, and the old one stops working, so a
     * mistyped address is fixed rather than left with a live link in it.
     */
    public function update(UpdateStaffRequest $request, User $staff): RedirectResponse
    {
        $actor = $request->user();
        $this->rules->ensureCanManage($actor, $staff);

        $changes = collect(['name', 'email'])
            ->filter(fn (string $field) => $request->has($field) && $request->validated($field) !== $staff->{$field})
            ->mapWithKeys(fn (string $field) => [$field => ['from' => $staff->{$field}, 'to' => $request->validated($field)]]);

        if ($changes->isEmpty()) {
            return back();
        }

        $token = DB::transaction(function () use ($staff, $actor, $changes) {
            $staff->update($changes->map(fn (array $change) => $change['to'])->all());

            StaffEvent::record($staff, StaffAction::DetailsChanged, $actor, ['changes' => $changes->all()]);

            if (! $changes->has('email') || $staff->isDeactivated()) {
                return null;
            }

            [, $token] = SchoolInvite::issueForStaff($staff);

            return $token;
        });

        if ($token !== null) {
            Mail::to($staff->email)->send(new StaffInvitation($staff, $token, $actor->name));
        }

        return back()->with('status', $token === null
            ? 'Their details have been saved.'
            : "Their details have been saved, and a new invite sent to {$staff->email}.");
    }
}
