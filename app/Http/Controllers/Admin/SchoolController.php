<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SchoolStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSchoolRequest;
use App\Mail\SchoolAdminInvitation;
use App\Models\School;
use App\Models\SchoolInvite;
use App\Models\User;
use App\Staff\Impersonation;
use App\Staff\SchoolRoles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

/**
 * The Super Admin's school list and the form that creates one.
 *
 * This is the Super Admin's landing screen: until schools exist there is
 * nothing else for the account that sits above all of them to do.
 */
class SchoolController extends Controller
{
    public function index(): Response
    {
        $schools = School::query()
            ->with(['admin', 'latestInvite'])
            ->latest()
            ->get()
            ->map(fn (School $school) => [
                'id' => $school->id,
                'name' => $school->name,
                'prefix' => $school->prefix,
                'host' => $school->host(),
                'url' => $school->url(),
                'logoUrl' => $school->logoUrl(),
                'status' => $school->status->value,
                'statusLabel' => $school->status->label(),
                'createdAt' => $school->created_at?->toDayDateTimeString(),
                'showUrl' => route('admin.schools.show', $school),
                /*
                 * Who is running the school, once somebody is. The Super
                 * Admin never typed a name (the person types their own when
                 * they accept), so until then there is nobody here to name
                 * and the row falls back to the invite below.
                 */
                'admin' => $school->admin === null ? null : [
                    'name' => $school->admin->name,
                    'email' => $school->admin->email,
                ],
                'invite' => $this->inviteState($school),
                'resendUrl' => route('admin.schools.invite', $school),
            ]);

        return Inertia::render('Admin/Schools/Index', [
            'schools' => $schools,
            'createUrl' => route('admin.schools.create'),
            'dashboardUrl' => route('admin.dashboard'),
            'logoutUrl' => route('admin.logout'),
        ]);
    }

    /**
     * How the school admin's invite currently stands, for the list to show.
     *
     * Only the newest invite matters: issuing one revokes whatever came
     * before it, so a school never has two live at once.
     *
     * @return array{email: string, state: string}|null
     */
    private function inviteState(School $school): ?array
    {
        $invite = $school->latestInvite;

        if ($invite === null) {
            return null;
        }

        return [
            'email' => $invite->email,
            'state' => match (true) {
                $invite->accepted_at !== null => 'accepted',
                $invite->revoked_at !== null => 'replaced',
                $invite->expires_at->isPast() => 'expired',
                default => 'sent',
            },
        ];
    }

    /**
     * One school, with everyone who works there and the roles they hold.
     *
     * Roles belong to a school's team, and this address has none, so they are
     * read with the team set to this school for the length of the query.
     */
    public function show(School $school, SchoolRoles $schoolRoles, Impersonation $impersonation): Response
    {
        [$users, $roles] = $schoolRoles->asSchool($school, fn () => [
            $school->users()->with('roles')->orderBy('name')->get(),
            Role::query()->where('school_id', $school->id)->orderBy('name')->get(['id', 'name']),
        ]);

        return Inertia::render('Admin/Schools/Show', [
            'school' => [
                'name' => $school->name,
                'prefix' => $school->prefix,
                'host' => $school->host(),
                'url' => $school->url(),
                'logoUrl' => $school->logoUrl(),
                'status' => $school->status->value,
                'statusLabel' => $school->status->label(),
            ],
            'users' => $users->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'avatarUrl' => $user->avatarUrl(),
                'status' => match (true) {
                    $user->isDeactivated() => 'deactivated',
                    $user->hasNotJoined() => 'invited',
                    default => 'active',
                },
                'roleNames' => $user->roles->pluck('name')->sort()->values(),
                // Only someone who has joined has a password to replace. An
                // invited person chooses their own from the link they were sent.
                'passwordUrl' => $user->hasNotJoined()
                    ? null
                    : route('admin.schools.users.password', [$school, $user]),
                'loginAsUrl' => $impersonation->canBecome($user, $school)
                    ? route('admin.schools.users.impersonate', [$school, $user])
                    : null,
            ])->values(),
            'roles' => $roles->map(fn (Role $role) => ['id' => $role->id, 'name' => $role->name])->values(),
            'addUserUrl' => route('admin.schools.users.store', $school),
            'backUrl' => route('admin.dashboard'),
            'dashboardUrl' => route('admin.dashboard'),
            'logoutUrl' => route('admin.logout'),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Schools/Create', [
            'submitUrl' => route('admin.schools.store'),
            'cancelUrl' => route('admin.dashboard'),
            'dashboardUrl' => route('admin.dashboard'),
            'logoutUrl' => route('admin.logout'),
            /*
             * The form shows the full address as the short part is typed, so
             * there is no doubt what it will be. The base comes from the
             * server so the screen never has to know it.
             */
            'baseDomain' => config('schools.base_domain'),
            'maxLogoKilobytes' => config('schools.max_logo_kilobytes'),
        ]);
    }

    public function store(StoreSchoolRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        /*
         * The logo is stored before the transaction so a failed upload never
         * leaves a half-made school behind. A file with no school is harmless
         * by comparison, because nothing points at it.
         */
        $logoPath = $request->file('logo')->store(School::uploadFolder($validated['subdomain'], 'logos'), 'public');

        [$school, $invite, $token] = DB::transaction(function () use ($validated, $logoPath) {
            $school = School::create([
                'subdomain' => $validated['subdomain'],
                'name' => $validated['name'],
                'prefix' => $validated['prefix'],
                'logo_path' => $logoPath,
                'status' => SchoolStatus::PendingSetup,
            ]);

            // Every school starts with School Admin and the ready-made roles,
            // so its admin can invite staff without designing roles first.
            app(SchoolRoles::class)->provision($school);

            [$invite, $token] = SchoolInvite::issueFor($school, $validated['admin_email']);

            return [$school, $invite, $token];
        });

        Mail::to($invite->email)->send(new SchoolAdminInvitation($school, $token));

        return redirect()
            ->route('admin.dashboard')
            ->with('status', "{$school->name} has been created and an invite sent to {$invite->email}.");
    }
}
