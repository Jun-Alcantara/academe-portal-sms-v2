<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\StaffAction;
use App\Enums\StarterRole;
use App\Models\School;
use App\Models\StaffEvent;
use App\Models\User;
use App\Staff\SchoolRoles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\Concerns\ManagesStaff;
use Tests\TestCase;

/**
 * A school's roles: the ones it starts with, and the School Admin's power to
 * shape them.
 */
class SchoolRolesTest extends TestCase
{
    use ManagesStaff, RefreshDatabase;

    /**
     * @return list<string>
     */
    private function permissionsOf(Role $role): array
    {
        return $role->permissions()->pluck('name')->sort()->values()->all();
    }

    /**
     * @param  list<Permission>  $permissions
     * @return list<string>
     */
    private function values(array $permissions): array
    {
        return collect($permissions)->map(fn (Permission $p) => $p->value)->sort()->values()->all();
    }

    public function test_a_new_school_starts_with_school_admin_and_the_ready_made_roles(): void
    {
        Storage::fake('public');
        Mail::fake();

        $this->actingAs(User::factory()->superAdmin()->create())->post(route('admin.schools.store'), [
            'subdomain' => 'mpnhs',
            'name' => 'Mariano Ponce National High School',
            'prefix' => 'MPNHS',
            'logo' => UploadedFile::fake()->image('logo.png'),
            'admin_email' => 'principal@example.com',
        ]);

        $school = School::where('subdomain', 'mpnhs')->firstOrFail();

        $this->assertEqualsCanonicalizing(
            [School::ADMIN_ROLE, 'Registrar', 'Cashier', 'Teacher'],
            Role::where('school_id', $school->id)->pluck('name')->all(),
        );

        foreach (StarterRole::cases() as $starter) {
            $this->assertSame(
                $this->values($starter->permissions()),
                $this->permissionsOf($this->role($school, $starter->value)),
            );
        }

        // School Admin holds everything through the bypass, never by ticks.
        $this->assertSame([], $this->permissionsOf($this->role($school, School::ADMIN_ROLE)));
    }

    public function test_the_ready_made_roles_match_the_decisions_document(): void
    {
        $this->assertSame($this->values([
            Permission::ManageGradeLevelsAndSections,
            Permission::ReviewApplicants,
            Permission::EditStudentNumbers,
            Permission::EnrollStudents,
            Permission::MoveStudentsToNextYear,
        ]), $this->values(StarterRole::Registrar->permissions()));

        $this->assertSame($this->values([
            Permission::GiveDiscounts,
            Permission::AddCharges,
            Permission::ChangePaymentPlan,
            Permission::RecordPayments,
            Permission::ValidateOnlinePayments,
            Permission::ViewFeeReports,
        ]), $this->values(StarterRole::Cashier->permissions()));

        $this->assertSame([], StarterRole::Teacher->permissions());
        $this->assertCount(17, Permission::cases());
    }

    public function test_a_school_that_already_existed_gets_the_same_roles_and_running_it_twice_adds_nothing(): void
    {
        $school = School::factory()->active()->create();

        app(SchoolRoles::class)->provision($school);
        app(SchoolRoles::class)->provision($school);

        $this->assertSame(4, Role::where('school_id', $school->id)->count());
    }

    public function test_the_school_admin_sees_every_role_with_school_admin_first(): void
    {
        $school = $this->openSchool();
        $admin = $this->person($school, [School::ADMIN_ROLE]);

        $this->actingAs($admin)->get($school->url('roles'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/Roles/Index')
                ->where('roles.0.name', School::ADMIN_ROLE)
                ->where('roles.0.isAdmin', true)
                ->has('roles', 4)
                ->where('permissionTotal', 17));
    }

    public function test_each_role_lists_what_it_can_do_grouped_and_in_plain_words(): void
    {
        $school = $this->openSchool();
        $admin = $this->person($school, [School::ADMIN_ROLE]);

        Role::where('school_id', $school->id)->where('name', 'Teacher')->sole()->syncPermissions([Permission::EnrollStudents->value, Permission::ManageSchoolYears->value]);

        $this->actingAs($admin)->get($school->url('roles'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('roles.0.canDo', [])
                ->where('roles.3.name', 'Teacher')
                ->where('roles.3.canDo', [
                    ['group' => 'School setup', 'things' => [Permission::ManageSchoolYears->label()]],
                    ['group' => 'Enrollment', 'things' => [Permission::EnrollStudents->label()]],
                ]));
    }

    public function test_the_school_admin_can_create_a_role(): void
    {
        $school = $this->openSchool();
        $admin = $this->person($school, [School::ADMIN_ROLE]);

        $this->actingAs($admin)->post($school->url('roles'), [
            'name' => 'Guidance',
            'permissions' => [Permission::EnrollStudents->value],
        ])->assertRedirect($school->url('roles'));

        $this->assertSame([Permission::EnrollStudents->value], $this->permissionsOf($this->role($school, 'Guidance')));
    }

    public function test_the_school_admin_can_rename_a_role_and_change_what_it_allows(): void
    {
        $school = $this->openSchool();
        $admin = $this->person($school, [School::ADMIN_ROLE]);
        $cashier = $this->role($school, 'Cashier');

        $this->actingAs($admin)->post($school->url("roles/{$cashier->id}"), [
            'name' => 'Accounting',
            'permissions' => [Permission::RecordPayments->value, Permission::VoidPayments->value],
        ])->assertRedirect($school->url('roles'));

        $cashier->refresh();
        $this->assertSame('Accounting', $cashier->name);
        $this->assertSame(
            $this->values([Permission::RecordPayments, Permission::VoidPayments]),
            $this->permissionsOf($cashier),
        );
    }

    public function test_removing_a_role_takes_it_off_its_holders_who_keep_their_other_roles(): void
    {
        $school = $this->openSchool();
        $admin = $this->person($school, [School::ADMIN_ROLE]);
        $holder = $this->person($school, ['Cashier', 'Registrar']);
        $cashier = $this->role($school, 'Cashier');

        $this->actingAs($admin)->get($school->url("roles/{$cashier->id}"))
            ->assertInertia(fn ($page) => $page->where('role.staffCount', 1));

        $this->actingAs($admin)->post($school->url("roles/{$cashier->id}/remove"))
            ->assertRedirect($school->url('roles'));

        $this->assertNull(Role::find($cashier->id));

        setPermissionsTeamId($school->id);
        $this->assertSame(['Registrar'], $holder->fresh()->getRoleNames()->all());

        $event = StaffEvent::where('subject_id', $holder->id)->sole();
        $this->assertSame(StaffAction::RolesChanged, $event->action);
        $this->assertSame($admin->id, $event->actor_id);
        $this->assertSame(['Cashier', 'Registrar'], $event->details['from']);
        $this->assertSame(['Registrar'], $event->details['to']);
    }

    public function test_school_admin_cannot_be_opened_changed_or_removed(): void
    {
        $school = $this->openSchool();
        $admin = $this->person($school, [School::ADMIN_ROLE]);
        $role = $this->role($school, School::ADMIN_ROLE);

        $this->actingAs($admin)->get($school->url("roles/{$role->id}"))->assertRedirect($school->url('roles'));

        $this->actingAs($admin)->post($school->url("roles/{$role->id}"), [
            'name' => 'Principal',
            'permissions' => [],
        ])->assertForbidden();

        $this->actingAs($admin)->post($school->url("roles/{$role->id}/remove"))->assertForbidden();

        $this->assertSame(School::ADMIN_ROLE, $role->fresh()->name);
    }

    public function test_nobody_but_the_school_admin_reaches_roles_even_with_manage_staff(): void
    {
        $school = $this->openSchool();
        $this->customRole($school, 'HR', [Permission::ManageStaff->value]);
        $hr = $this->person($school, ['HR']);
        $cashier = $this->role($school, 'Cashier');

        $this->actingAs($hr)->get($school->url('roles'))->assertRedirect($school->url());
        $this->actingAs($hr)->get($school->url('roles/new'))->assertRedirect($school->url());
        $this->actingAs($hr)->post($school->url('roles'), ['name' => 'X', 'permissions' => []])->assertForbidden();
        $this->actingAs($hr)->post($school->url("roles/{$cashier->id}"), [
            'name' => 'Cashier',
            'permissions' => [Permission::ManageStaff->value],
        ])->assertForbidden();
        $this->actingAs($hr)->post($school->url("roles/{$cashier->id}/remove"))->assertForbidden();
    }

    public function test_a_role_name_is_unique_within_the_school_but_not_across_schools(): void
    {
        $school = $this->openSchool();
        $other = $this->openSchool('other');
        $admin = $this->person($school, [School::ADMIN_ROLE]);

        $this->actingAs($admin)->post($school->url('roles'), ['name' => 'Cashier', 'permissions' => []])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)->post($school->url('roles'), ['name' => School::ADMIN_ROLE, 'permissions' => []])
            ->assertSessionHasErrors('name');

        // The other school has its own Cashier; that is no reason to refuse a
        // name here, and this school's new role does not touch it.
        $this->actingAs($admin)->post($school->url('roles'), ['name' => 'Librarian', 'permissions' => []])
            ->assertSessionHasNoErrors();
        $this->assertFalse(Role::where('school_id', $other->id)->where('name', 'Librarian')->exists());
    }

    public function test_only_permissions_on_the_list_can_be_ticked(): void
    {
        $school = $this->openSchool();
        $admin = $this->person($school, [School::ADMIN_ROLE]);

        $this->actingAs($admin)->post($school->url('roles'), [
            'name' => 'Made up',
            'permissions' => ['everything.forever'],
        ])->assertSessionHasErrors('permissions.0');
    }

    public function test_another_schools_role_is_not_found(): void
    {
        $school = $this->openSchool();
        $other = $this->openSchool('other');
        $admin = $this->person($school, [School::ADMIN_ROLE]);
        $theirs = $this->role($other, 'Cashier');

        $this->actingAs($admin)->get($school->url("roles/{$theirs->id}"))->assertNotFound();
        $this->actingAs($admin)->post($school->url("roles/{$theirs->id}/remove"))->assertNotFound();

        $this->assertNotNull($theirs->fresh());
    }
}
