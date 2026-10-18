<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\StaffAction;
use App\Mail\StaffInvitation;
use App\Models\School;
use App\Models\SchoolInvite;
use App\Models\StaffEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\ManagesStaff;
use Tests\TestCase;

/**
 * Bringing staff in: the invite, the email, the link, and the rules about
 * which roles the person inviting is allowed to hand out.
 */
class StaffInvitationTest extends TestCase
{
    use ManagesStaff, RefreshDatabase;

    private School $school;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        $this->school = $this->openSchool();
        $this->admin = $this->person($this->school, [School::ADMIN_ROLE]);
    }

    /**
     * Invite someone and hand back the plain token from the email sent.
     *
     * @param  list<string>  $roles
     */
    private function invite(string $email = 'ana@example.com', array $roles = ['Cashier'], ?User $by = null): string
    {
        $this->actingAs($by ?? $this->admin)->post($this->school->url('staff'), [
            'name' => 'Ana Reyes',
            'email' => $email,
            'roles' => array_map(fn (string $role) => $this->role($this->school, $role)->id, $roles),
        ])->assertSessionHasNoErrors();

        $token = null;
        Mail::assertSent(StaffInvitation::class, function (StaffInvitation $mail) use ($email, &$token) {
            $token = $mail->token;

            return $mail->hasTo($email);
        });

        return $token;
    }

    private function accept(string $token): TestResponse
    {
        auth()->logout();

        return $this->post($this->school->url("invite/{$token}"), [
            'name' => 'Ana Reyes',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ]);
    }

    public function test_inviting_makes_an_account_with_roles_but_no_password_and_sends_an_email(): void
    {
        $this->invite(roles: ['Cashier', 'Registrar']);

        $ana = User::where('email', 'ana@example.com')->sole();
        $this->assertSame($this->school->id, $ana->school_id);
        $this->assertNull($ana->password);

        setPermissionsTeamId($this->school->id);
        $this->assertEqualsCanonicalizing(['Cashier', 'Registrar'], $ana->getRoleNames()->all());

        $event = StaffEvent::where('subject_id', $ana->id)->sole();
        $this->assertSame(StaffAction::Invited, $event->action);
        $this->assertSame($this->admin->id, $event->actor_id);
    }

    public function test_the_invited_person_chooses_their_password_and_lands_on_the_dashboard_signed_in(): void
    {
        $token = $this->invite();
        auth()->logout();

        $this->get($this->school->url("invite/{$token}"))
            ->assertInertia(fn ($page) => $page->where('valid', true)->where('name', 'Ana Reyes'));

        $this->accept($token)->assertRedirect($this->school->url());

        $ana = User::where('email', 'ana@example.com')->sole();
        $this->assertAuthenticatedAs($ana);
        $this->assertNotNull($ana->password);
        $this->assertTrue(StaffEvent::where('subject_id', $ana->id)->where('action', StaffAction::Joined)->exists());
    }

    public function test_the_link_stops_working_once_used(): void
    {
        $token = $this->invite();
        $this->accept($token);

        $this->accept($token)->assertStatus(410);
    }

    public function test_the_link_stops_working_once_replaced_by_a_resend(): void
    {
        $token = $this->invite();
        $ana = User::where('email', 'ana@example.com')->sole();

        $this->actingAs($this->admin)->post($this->school->url("staff/{$ana->id}/resend"));

        $this->accept($token)->assertStatus(410);
    }

    public function test_the_link_runs_out_after_seven_days(): void
    {
        $token = $this->invite();

        $this->travel(7)->days();
        $this->travel(1)->minute();

        $this->accept($token)->assertStatus(410);
    }

    public function test_an_email_used_anywhere_in_the_system_cannot_be_invited(): void
    {
        $other = $this->openSchool('other');
        User::factory()->create(['email' => 'taken@example.com', 'school_id' => $other->id]);
        User::factory()->superAdmin()->create(['email' => 'boss@example.com']);

        foreach (['taken@example.com', 'boss@example.com', $this->admin->email] as $email) {
            $this->actingAs($this->admin)->post($this->school->url('staff'), [
                'name' => 'Someone',
                'email' => $email,
                'roles' => [$this->role($this->school, 'Cashier')->id],
            ])->assertSessionHasErrors('email');
        }

        Mail::assertNothingSent();
    }

    public function test_at_least_one_role_is_needed(): void
    {
        $this->actingAs($this->admin)->post($this->school->url('staff'), [
            'name' => 'Someone',
            'email' => 'someone@example.com',
            'roles' => [],
        ])->assertSessionHasErrors('roles');
    }

    public function test_someone_with_manage_staff_cannot_give_a_role_beyond_what_they_can_do(): void
    {
        $this->customRole($this->school, 'HR', [Permission::ManageStaff->value, Permission::RecordPayments->value]);
        $hr = $this->person($this->school, ['HR']);

        // Cashier allows more than recording payments, which HR cannot do.
        $this->actingAs($hr)->post($this->school->url('staff'), [
            'name' => 'Ana Reyes',
            'email' => 'ana@example.com',
            'roles' => [$this->role($this->school, 'Cashier')->id],
        ])->assertSessionHasErrors('roles');

        $this->assertFalse(User::where('email', 'ana@example.com')->exists());
    }

    public function test_someone_with_manage_staff_can_give_a_role_within_what_they_can_do(): void
    {
        $this->customRole($this->school, 'HR', [Permission::ManageStaff->value, Permission::RecordPayments->value]);
        $this->customRole($this->school, 'Collector', [Permission::RecordPayments->value]);
        $hr = $this->person($this->school, ['HR']);

        $this->invite(roles: ['Collector', 'Teacher'], by: $hr);

        $this->assertTrue(User::where('email', 'ana@example.com')->exists());
    }

    public function test_only_the_school_admin_can_give_school_admin_or_a_role_with_manage_staff(): void
    {
        $this->customRole($this->school, 'HR', [Permission::ManageStaff->value]);
        $hr = $this->person($this->school, ['HR']);

        foreach ([School::ADMIN_ROLE, 'HR'] as $role) {
            $this->actingAs($hr)->post($this->school->url('staff'), [
                'name' => 'Ana Reyes',
                'email' => 'ana@example.com',
                'roles' => [$this->role($this->school, $role)->id],
            ])->assertSessionHasErrors('roles');
        }

        // The School Admin can give both — a second School Admin included.
        $this->invite(roles: [School::ADMIN_ROLE]);
        $this->invite('ben@example.com', ['HR']);
    }

    public function test_the_invite_screen_greys_out_roles_that_cannot_be_given(): void
    {
        $this->customRole($this->school, 'HR', [Permission::ManageStaff->value]);
        $hr = $this->person($this->school, ['HR']);

        $this->actingAs($hr)->get($this->school->url('staff/invite'))
            ->assertInertia(fn ($page) => $page
                ->component('School/Staff/Invite')
                ->where('roles', fn ($roles) => collect($roles)->firstWhere('name', School::ADMIN_ROLE)['grantable'] === false
                    && collect($roles)->firstWhere('name', 'Teacher')['grantable'] === true));
    }

    public function test_a_role_from_another_school_cannot_be_given(): void
    {
        $other = $this->openSchool('other');

        $this->actingAs($this->admin)->post($this->school->url('staff'), [
            'name' => 'Ana Reyes',
            'email' => 'ana@example.com',
            'roles' => [$this->role($other, 'Cashier')->id],
        ])->assertSessionHasErrors('roles');
    }

    public function test_without_manage_staff_the_staff_screens_are_refused(): void
    {
        $cashier = $this->person($this->school, ['Cashier']);

        $this->actingAs($cashier)->get($this->school->url('staff'))->assertRedirect($this->school->url());
        $this->actingAs($cashier)->get($this->school->url('staff/invite'))->assertRedirect($this->school->url());
        $this->actingAs($cashier)->post($this->school->url('staff'), [])->assertForbidden();
        $this->actingAs($cashier)->get($this->school->url("staff/{$this->admin->id}"))->assertRedirect($this->school->url());
    }

    public function test_staff_invites_and_the_school_admin_invite_do_not_replace_each_other(): void
    {
        [$adminInvite] = SchoolInvite::issueFor($this->school, 'second-admin@example.com');

        $this->invite();
        $this->invite('ben@example.com');

        $this->assertTrue(SchoolInvite::whereKey($adminInvite->id)->outstanding()->exists());
        $this->assertSame(3, $this->school->invites()->outstanding()->count());
    }
}
