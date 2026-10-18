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
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

/**
 * A school's roles: the list, and creating, changing and removing one.
 *
 * The School Admin's alone — the routes say so — because changing a role
 * changes what everyone holding it can do at once. School Admin itself is
 * listed but never editable: it holds everything, always, so a school can
 * never lock itself out.
 */
class RoleController extends Controller
{
    public function index(): Response
    {
        $roles = $this->schoolRoles()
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
                'editUrl' => route('school.roles.edit', $role),
            ]);

        return Inertia::render('School/Roles/Index', [
            'roles' => $roles,
            'permissionTotal' => count(Permission::cases()),
            'createUrl' => route('school.roles.create'),
            'logoutUrl' => route('school.logout'),
        ]);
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
            'school_id' => app(CurrentSchool::class)->getOrFail()->id,
        ]);

        $role->syncPermissions($request->validated('permissions'));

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

        return redirect()->route('school.roles')->with('status', "The {$role->name} role has been saved.");
    }

    /**
     * Remove a role, and take it off everyone who held it.
     *
     * The screen has already said how many people that is. They keep every
     * other role they have, and each of them gets a line in the staff history
     * saying who removed it — the role is gone, but the record of who had it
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

        return redirect()->route('school.roles')->with('status', "The {$role->name} role has been removed.");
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
     * @return Builder<Role>
     */
    private function schoolRoles(): Builder
    {
        return Role::query()->where('school_id', app(CurrentSchool::class)->getOrFail()->id);
    }
}
