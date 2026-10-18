<?php

namespace App\Staff;

use App\Enums\Permission;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/**
 * Who may do what to whom on the staff screens.
 *
 * Every rule here is checked by the server on the action itself. The screens
 * ask the same questions to decide what to offer, but hiding a button is
 * never the protection.
 *
 * Two rules from the decisions document, and the one that follows from them:
 *
 * - You cannot give someone a role that allows something you are not allowed
 *   to do yourself, and only a School Admin can give a role that includes
 *   Manage staff (or School Admin itself).
 * - You cannot deactivate or reactivate someone who can do something you
 *   cannot — so only a School Admin can deactivate a School Admin, or anyone
 *   who can manage staff.
 * - The same reach decides whose roles and details you can change at all.
 *   Otherwise someone barred from deactivating a School Admin could simply
 *   take the role away instead.
 */
class StaffRules
{
    /**
     * Whether the actor may give — or take away — this role.
     */
    public function canGrant(User $actor, Role $role): bool
    {
        if ($actor->isSchoolAdmin()) {
            return true;
        }

        if ($role->name === School::ADMIN_ROLE) {
            return false;
        }

        $permissions = $role->permissions->pluck('name');

        if ($permissions->contains(Permission::ManageStaff->value)) {
            return false;
        }

        return $permissions->diff($this->permissionsOf($actor))->isEmpty();
    }

    /**
     * Whether the actor's reach covers this staff member: everything they can
     * do, the actor can do too.
     */
    public function canManage(User $actor, User $staff): bool
    {
        if ($actor->isSchoolAdmin()) {
            return true;
        }

        if ($staff->isSchoolAdmin()) {
            return false;
        }

        $permissions = $this->permissionsOf($staff);

        if ($permissions->contains(Permission::ManageStaff->value)) {
            return false;
        }

        return $permissions->diff($this->permissionsOf($actor))->isEmpty();
    }

    /**
     * Whether the actor may switch this account off. Nobody can switch off
     * their own, and a school is never left without a School Admin who can
     * sign in.
     */
    public function canDeactivate(User $actor, User $staff): bool
    {
        return $actor->isNot($staff)
            && ! $staff->isDeactivated()
            && $this->canManage($actor, $staff)
            && ! $this->isLastActiveAdmin($staff);
    }

    /**
     * Whether this person is the only School Admin left who can sign in.
     * Taking the role from them, or switching them off, would lock the school
     * out of everything only a School Admin can do.
     */
    public function isLastActiveAdmin(User $staff): bool
    {
        if (! $staff->isSchoolAdmin()) {
            return false;
        }

        return $this->activeAdmins($staff->school)->every(fn (User $admin) => $admin->is($staff));
    }

    /**
     * Refuse the request outright when the staff member is beyond the
     * actor's reach. The screen never offers it; this is for a request sent
     * by hand.
     */
    public function ensureCanManage(User $actor, User $staff): void
    {
        abort_unless(
            $this->canManage($actor, $staff),
            403,
            'Only a School Admin can change someone who can do things you cannot.',
        );
    }

    /**
     * Find the roles being given, in this school, and refuse the lot if any
     * of them is one the actor may not give.
     *
     * @param  list<int>  $roleIds
     * @return EloquentCollection<int, Role>
     *
     * @throws ValidationException
     */
    public function rolesToGrant(User $actor, array $roleIds): EloquentCollection
    {
        $roles = Role::query()
            ->with('permissions')
            ->where('school_id', $actor->school_id)
            ->whereKey($roleIds)
            ->get();

        if ($roles->count() !== count(array_unique($roleIds))) {
            throw ValidationException::withMessages(['roles' => 'One of those roles does not exist.']);
        }

        $refused = $roles->reject(fn (Role $role) => $this->canGrant($actor, $role));

        if ($refused->isNotEmpty()) {
            throw ValidationException::withMessages([
                'roles' => "You cannot give the {$refused->first()->name} role: ".$this->whyNotGrantable($refused->first()),
            ]);
        }

        return $roles;
    }

    /**
     * Why someone without School Admin cannot give this role, in a sentence
     * the screen can show beside it.
     */
    public function whyNotGrantable(Role $role): string
    {
        if ($role->name === School::ADMIN_ROLE || $role->permissions->contains('name', Permission::ManageStaff->value)) {
            return 'only a School Admin can give it.';
        }

        return 'it allows something you are not allowed to do yourself.';
    }

    /**
     * @return Collection<int, string>
     */
    private function permissionsOf(User $user): Collection
    {
        return $user->getAllPermissions()->pluck('name');
    }

    /**
     * @return Collection<int, User>
     */
    private function activeAdmins(School $school): Collection
    {
        return $school->users()
            ->whereNull('deactivated_at')
            ->whereNotNull('password')
            ->role(School::ADMIN_ROLE)
            ->get();
    }
}
