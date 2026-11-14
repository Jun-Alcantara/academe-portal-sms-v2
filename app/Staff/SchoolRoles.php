<?php

namespace App\Staff;

use App\Enums\Permission;
use App\Enums\StarterRole;
use App\Models\School;
use Closure;
use Spatie\Permission\Models\Permission as PermissionRecord;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * The rows behind a school's roles: the permission list written to the
 * database, and the roles a school starts with.
 *
 * Roles are scoped to a team and the team is the school. Spatie reads the team
 * from whatever ResolveSchool set for the request, which is nothing on the
 * Super Admin's address, where schools are created. So everything here names
 * the school it is working on and sets the team for the length of the call.
 */
class SchoolRoles
{
    /**
     * Make sure every permission in the list has its database row.
     *
     * Rows are only ever added. One that leaves the list is left alone,
     * because roles that ticked it still point at it; taking it away is a
     * decision for whoever removes the feature, made on purpose.
     */
    public function syncPermissions(): void
    {
        foreach (Permission::cases() as $permission) {
            PermissionRecord::findOrCreate($permission->value, 'web');
        }
    }

    /**
     * Give a school its School Admin role and the ready-made roles.
     *
     * Only creates what is missing, so running it twice is harmless, but it
     * is only ever run when a school is created, and once for the schools that
     * existed before roles did. Run later, it would bring back a ready-made
     * role the school had deliberately removed.
     */
    public function provision(School $school): void
    {
        $this->syncPermissions();

        $this->asSchool($school, function () use ($school) {
            $this->adminRole($school);

            foreach (StarterRole::cases() as $starter) {
                $role = Role::query()->firstOrCreate([
                    'name' => $starter->value,
                    'guard_name' => 'web',
                    'school_id' => $school->id,
                ]);

                if ($role->wasRecentlyCreated) {
                    $role->syncPermissions(array_map(
                        fn (Permission $permission) => $permission->value,
                        $starter->permissions(),
                    ));
                }
            }
        });
    }

    /**
     * The school's own School Admin role, made if it is missing.
     *
     * It carries no ticked permissions: School Admin holds everything through
     * the bypass in AppServiceProvider, which is what keeps it from going
     * stale as features add permissions of their own.
     */
    public function adminRole(School $school): Role
    {
        return Role::query()->firstOrCreate([
            'name' => School::ADMIN_ROLE,
            'guard_name' => 'web',
            'school_id' => $school->id,
        ]);
    }

    /**
     * Run something with Spatie's team set to this school, then put back
     * whatever it was before, handing back whatever the callback returned.
     *
     * Public for the Super Admin's screens, which work on a school's people
     * from an address that belongs to no school.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function asSchool(School $school, Closure $callback): mixed
    {
        $registrar = app(PermissionRegistrar::class);
        $previous = $registrar->getPermissionsTeamId();

        $registrar->setPermissionsTeamId($school->id);

        try {
            return $callback();
        } finally {
            $registrar->setPermissionsTeamId($previous);
        }
    }
}
