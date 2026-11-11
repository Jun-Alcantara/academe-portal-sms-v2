<?php

namespace App\Http\Controllers\School\Staff;

use App\Enums\Permission;
use App\Enums\StaffAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Staff\SaveRoleRequest;
use App\Models\School;
use App\Models\StaffEvent;
use App\Models\User;
use App\Tenancy\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

/**
 * A school's roles: the list, and creating, changing and removing one.
 *
 * The School Admin's alone (the routes say so) because changing a role
 * changes what everyone holding it can do at once. School Admin itself is
 * listed but never editable: it holds everything, always, so a school can
 * never lock itself out.
 */
class RoleController extends Controller
{
    /** How the Getting started list marks the visits it sends here. */
    private const FROM_GETTING_STARTED = ['from' => 'getting-started'];

    /**
     * Opened from the dashboard's Getting started list, the page keeps
     * offering "These roles work for us", which leads back there.
     */
    public function index(Request $request): Response
    {
        $fromGettingStarted = $this->fromGettingStarted($request);

        $roles = $this->schoolRoles()
            ->with('permissions:id,name')
            ->withCount(['permissions', 'users'])
            ->orderBy('name')
            ->get()
            // School Admin first: it is the one every other role is measured against.
            ->sortByDesc(fn (Role $role) => $role->name === School::ADMIN_ROLE)
            ->values()
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'isAdmin' => $role->name === School::ADMIN_ROLE,
                'permissionCount' => $role->permissions_count,
                'staffCount' => $role->users_count,
                'canDo' => $this->canDo($role->permissions->pluck('name')),
                'editUrl' => route('school.roles.edit', $role),
            ]);

        return Inertia::render('School/Roles/Index', [
            'roles' => $roles,
            'permissionTotal' => count(Permission::cases()),
            'checked' => $this->school()->roles_checked_at !== null,
            'fromGettingStarted' => $fromGettingStarted,
            'checkedUrl' => route('school.roles.checked', $fromGettingStarted ? self::FROM_GETTING_STARTED : []),
            'createUrl' => route('school.roles.create'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /**
     * The School Admin says the roles as they stand work for the school,
     * which ticks "Roles checked" on the Getting started list.
     */
    public function checked(Request $request): RedirectResponse
    {
        $this->markChecked();

        return redirect()
            ->route($this->fromGettingStarted($request) ? 'school.dashboard' : 'school.roles')
            ->with('status', 'Roles checked. You can invite your staff now.');
    }

    public function create(): Response
    {
        return $this->editor(null);
    }

    public function store(SaveRoleRequest $request): RedirectResponse
    {
        $role = Role::create([
            'name' => $request->validated('name'),
            'guard_name' => 'web',
            'school_id' => $this->school()->id,
        ]);

        $role->syncPermissions($request->validated('permissions'));
        $this->markChecked();

        return redirect()->route('school.roles')->with('status', "The {$role->name} role has been created.");
    }

    public function edit(Role $role): Response|RedirectResponse
    {
        if ($role->name === School::ADMIN_ROLE) {
            return redirect()->route('school.roles');
        }

        return $this->editor($role);
    }

    public function update(SaveRoleRequest $request, Role $role): RedirectResponse
    {
        abort_if($role->name === School::ADMIN_ROLE, 403, 'School Admin always has every permission.');

        $role->update(['name' => $request->validated('name')]);
        $role->syncPermissions($request->validated('permissions'));
        $this->markChecked();

        return redirect()->route('school.roles')->with('status', "The {$role->name} role has been saved.");
    }

    /**
     * Remove a role, and take it off everyone who held it.
     *
     * The screen has already said how many people that is. They keep every
     * other role they have, and each of them gets a line in the staff history
     * saying who removed it. The role is gone, but the record of who had it
     * is not.
     */
    public function destroy(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->name === School::ADMIN_ROLE, 403, 'School Admin cannot be removed.');

        DB::transaction(function () use ($request, $role) {
            $role->users()->get()->each(function (User $holder) use ($request, $role) {
                $before = $holder->getRoleNames()->sort()->values()->all();
                $holder->removeRole($role);

                StaffEvent::record($holder, StaffAction::RolesChanged, $request->user(), [
                    'from' => $before,
                    'to' => array_values(array_diff($before, [$role->name])),
                    'reason' => "The {$role->name} role was removed from the school.",
                ]);
            });

            $role->delete();
        });

        $this->markChecked();

        return redirect()->route('school.roles')->with('status', "The {$role->name} role has been removed.");
    }

    /**
     * What a role allows, in plain words, grouped the way the role editor
     * groups them. Groups the role has nothing in are left out.
     *
     * @param  Collection<int, string>  $names
     * @return list<array{group: string, things: list<string>}>
     */
    private function canDo(Collection $names): array
    {
        return collect(Permission::grouped())
            ->map(fn (array $permissions, string $group) => [
                'group' => $group,
                'things' => collect($permissions)
                    ->filter(fn (Permission $permission) => $names->contains($permission->value))
                    ->map(fn (Permission $permission) => $permission->label())
                    ->values()
                    ->all(),
            ])
            ->filter(fn (array $group) => $group['things'] !== [])
            ->values()
            ->all();
    }

    private function editor(?Role $role): Response
    {
        return Inertia::render('School/Roles/Edit', [
            'role' => $role === null ? null : [
                'id' => $role->id,
                'name' => $role->name,
                'permissions' => $role->permissions->pluck('name')->values(),
                'staffCount' => $role->users()->count(),
            ],
            'permissionGroups' => collect(Permission::grouped())
                ->map(fn (array $permissions, string $group) => [
                    'label' => $group,
                    'permissions' => array_map(fn (Permission $permission) => [
                        'value' => $permission->value,
                        'label' => $permission->label(),
                    ], $permissions),
                ])
                ->values(),
            'submitUrl' => $role === null ? route('school.roles.store') : route('school.roles.update', $role),
            'deleteUrl' => $role === null ? null : route('school.roles.destroy', $role),
            'backUrl' => route('school.roles'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /**
     * Working on the roles in any way is looking at them, so it ticks "Roles
     * checked" too. The first date is kept: it says when they were first
     * settled.
     */
    private function markChecked(): void
    {
        $school = $this->school();

        if ($school->roles_checked_at === null) {
            $school->update(['roles_checked_at' => now()]);
        }
    }

    private function fromGettingStarted(Request $request): bool
    {
        return $request->query('from') === self::FROM_GETTING_STARTED['from'];
    }

    private function school(): School
    {
        return app(CurrentSchool::class)->getOrFail();
    }

    /**
     * @return Builder<Role>
     */
    private function schoolRoles(): Builder
    {
        return Role::query()->where('school_id', $this->school()->id);
    }
}
