<?php

namespace Tests\Concerns;

use App\Models\School;
use App\Models\User;
use App\Staff\SchoolRoles;
use Spatie\Permission\Models\Role;

/**
 * An open school with people in it, for the staff and roles screens — which
 * only exist once setup is finished.
 */
trait ManagesStaff
{
    private function openSchool(string $subdomain = 'mpnhs'): School
    {
        $school = School::factory()->active()->create(['subdomain' => $subdomain]);

        app(SchoolRoles::class)->provision($school);

        return $school;
    }

    /**
     * Someone at the school holding the roles named. Signed up unless the
     * factory state says otherwise.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function person(School $school, array $roles, array $attributes = [], ?callable $state = null): User
    {
        $factory = User::factory();
        $factory = $state ? $state($factory) : $factory;

        $user = $factory->create($attributes + ['school_id' => $school->id]);

        setPermissionsTeamId($school->id);
        $user->assignRole($roles);

        return $user->fresh();
    }

    private function role(School $school, string $name): Role
    {
        return Role::query()->where('school_id', $school->id)->where('name', $name)->firstOrFail();
    }

    /**
     * A role of the school's own that allows just the permissions given.
     *
     * @param  list<string>  $permissions
     */
    private function customRole(School $school, string $name, array $permissions): Role
    {
        setPermissionsTeamId($school->id);

        $role = Role::create(['name' => $name, 'guard_name' => 'web', 'school_id' => $school->id]);
        $role->syncPermissions($permissions);

        return $role;
    }
}
