<?php

namespace Tests\Feature;

use App\Enums\StaffAction;
use App\Mail\StaffInvitation;
use App\Models\School;
use App\Models\StaffEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\ManagesStaff;
use Tests\TestCase;

/**
 * The Super Admin's page for one school: its people and their roles, adding
 * someone, and setting a joined person's password.
 */
class SuperAdminSchoolUsersTest extends TestCase
{
    use ManagesStaff, RefreshDatabase;

    private School $school;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->school = $this->openSchool();
        $this->superAdmin = User::factory()->superAdmin()->create();
    }

    public function test_the_school_page_lists_its_users_with_their_roles(): void
    {
        $this->person($this->school, [School::ADMIN_ROLE], ['name' => 'A Admin']);
        $this->person($this->school, ['Cashier'], ['name' => 'B Invited'], fn ($f) => $f->invited());
        $this->person($this->openSchool('other'), ['Cashier'], ['name' => 'Elsewhere']);

        $this->actingAs($this->superAdmin)
            ->get(route('admin.schools.show', $this->school))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Admin/Schools/Show')
                ->has('users', 2)
                ->where('users.0.name', 'A Admin')
                ->where('users.0.roleNames', [School::ADMIN_ROLE])
                ->where('users.0.status', 'active')
                ->where('users.1.roleNames', ['Cashier'])
                ->where('users.1.status', 'invited')
                ->where('users.1.passwordUrl', null)
                ->has('roles'));
    }

    public function test_only_a_super_admin_can_open_the_school_page(): void
    {
        $admin = $this->person($this->school, [School::ADMIN_ROLE]);

        $this->actingAs($admin)
            ->get(route('admin.schools.show', $this->school))
            ->assertForbidden();
    }

    public function test_the_super_admin_can_add_a_user_with_roles_and_they_are_invited(): void
    {
        $cashier = $this->role($this->school, 'Cashier');

        $this->actingAs($this->superAdmin)
            ->post(route('admin.schools.users.store', $this->school), [
                'name' => 'Maria Santos',
                'email' => 'maria@school.test',
                'roles' => [$cashier->id],
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'maria@school.test')->firstOrFail();

        $this->assertSame($this->school->id, $user->school_id);
        $this->assertTrue($user->hasNotJoined());

        setPermissionsTeamId($this->school->id);
        $this->assertSame(['Cashier'], $user->getRoleNames()->all());

        Mail::assertSent(StaffInvitation::class, fn ($mail) => $mail->hasTo('maria@school.test'));
        $this->assertTrue(StaffEvent::query()
            ->where('subject_id', $user->id)
            ->where('action', StaffAction::Invited)
            ->where('actor_id', $this->superAdmin->id)
            ->exists());
    }

    public function test_a_role_from_another_school_is_refused(): void
    {
        $foreign = $this->role($this->openSchool('other'), 'Cashier');

        $this->actingAs($this->superAdmin)
            ->post(route('admin.schools.users.store', $this->school), [
                'name' => 'Maria Santos',
                'email' => 'maria@school.test',
                'roles' => [$foreign->id],
            ])
            ->assertSessionHasErrors('roles.0');

        $this->assertDatabaseMissing('users', ['email' => 'maria@school.test']);
    }

    public function test_the_super_admin_can_set_a_joined_users_password_and_it_is_logged(): void
    {
        $staff = $this->person($this->school, ['Cashier']);

        $this->actingAs($this->superAdmin)
            ->put(route('admin.schools.users.password', [$this->school, $staff]), [
                'password' => 'a-new-Password-123',
                'password_confirmation' => 'a-new-Password-123',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('a-new-Password-123', $staff->fresh()->password));

        $event = StaffEvent::query()->where('subject_id', $staff->id)->sole();
        $this->assertSame(StaffAction::PasswordSet, $event->action);
        $this->assertSame($this->superAdmin->id, $event->actor_id);
        $this->assertStringNotContainsString('a-new-Password-123', (string) json_encode($event->details));
    }

    public function test_the_passwords_must_match(): void
    {
        $staff = $this->person($this->school, ['Cashier']);

        $this->actingAs($this->superAdmin)
            ->put(route('admin.schools.users.password', [$this->school, $staff]), [
                'password' => 'a-new-Password-123',
                'password_confirmation' => 'something-else',
            ])
            ->assertSessionHasErrors('password');
    }

    public function test_an_invited_user_cannot_have_their_password_set(): void
    {
        $invited = $this->person($this->school, ['Cashier'], [], fn ($f) => $f->invited());

        $this->actingAs($this->superAdmin)
            ->put(route('admin.schools.users.password', [$this->school, $invited]), [
                'password' => 'a-new-Password-123',
                'password_confirmation' => 'a-new-Password-123',
            ])
            ->assertStatus(409);

        $this->assertTrue($invited->fresh()->hasNotJoined());
    }

    public function test_a_user_from_another_school_cannot_be_reached_through_this_school(): void
    {
        $elsewhere = $this->person($this->openSchool('other'), ['Cashier']);

        $this->actingAs($this->superAdmin)
            ->put(route('admin.schools.users.password', [$this->school, $elsewhere]), [
                'password' => 'a-new-Password-123',
                'password_confirmation' => 'a-new-Password-123',
            ])
            ->assertNotFound();
    }
}
