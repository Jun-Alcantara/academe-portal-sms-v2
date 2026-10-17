<?php

namespace Tests\Feature;

use App\Mail\SchoolAdminInvitation;
use App\Models\School;
use App\Models\SchoolInvite;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Being invited to run a school: the emailed link, the account it makes, and
 * the ways a link stops working.
 */
class SchoolAdminInvitationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: School, 1: string}
     */
    private function schoolWithInvite(string $email = 'principal@example.com'): array
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);
        [, $token] = SchoolInvite::issueFor($school, $email);

        return [$school, $token];
    }

    public function test_the_link_opens_a_page_asking_for_a_name_and_password(): void
    {
        [$school, $token] = $this->schoolWithInvite();

        $this->get($school->url("invite/{$token}"))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/Invitation')
                ->where('valid', true)
                // Shown so the person knows which account this is, and fixed:
                // the invite was issued to this address and no other.
                ->where('email', 'principal@example.com')
                ->where('schoolName', $school->name));
    }

    public function test_accepting_creates_the_account_signs_them_in_and_lands_on_setup(): void
    {
        [$school, $token] = $this->schoolWithInvite();

        $this->post($school->url("invite/{$token}"), [
            'name' => 'Maria Santos',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertRedirect($school->url('setup'));

        $user = User::firstWhere('email', 'principal@example.com');

        $this->assertNotNull($user);
        $this->assertSame('Maria Santos', $user->name);
        $this->assertSame($school->id, $user->school_id);
        $this->assertAuthenticatedAs($user);
    }

    public function test_the_new_account_holds_the_school_admin_role_for_its_own_school(): void
    {
        [$school, $token] = $this->schoolWithInvite();

        $this->post($school->url("invite/{$token}"), [
            'name' => 'Maria Santos',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ]);

        $user = User::firstWhere('email', 'principal@example.com');

        setPermissionsTeamId($school->id);
        $this->assertTrue($user->fresh()->hasRole(School::ADMIN_ROLE));
    }

    public function test_the_new_account_can_sign_in_again_with_the_password_it_chose(): void
    {
        [$school, $token] = $this->schoolWithInvite();

        $this->post($school->url("invite/{$token}"), [
            'name' => 'Maria Santos',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ]);

        $this->post($school->url('logout'));
        $this->assertGuest();

        $this->post($school->url('login'), [
            'email' => 'principal@example.com',
            'password' => 'a-strong-password',
        ])->assertRedirect($school->url());

        $this->assertAuthenticated();
    }

    public function test_two_passwords_that_do_not_match_are_refused(): void
    {
        [$school, $token] = $this->schoolWithInvite();

        $this->post($school->url("invite/{$token}"), [
            'name' => 'Maria Santos',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-different-password',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_link_that_has_been_used_cannot_be_used_again(): void
    {
        [$school, $token] = $this->schoolWithInvite();

        $this->post($school->url("invite/{$token}"), [
            'name' => 'Maria Santos',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ]);

        $this->post($school->url('logout'));

        // The page still renders, with a plain explanation rather than an
        // error screen — the person is holding a dead link and needs to be
        // told what to do about it.
        $this->get($school->url("invite/{$token}"))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('valid', false)->where('email', null));

        $this->post($school->url("invite/{$token}"), [
            'name' => 'Someone Else',
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
        ])->assertGone();

        $this->assertDatabaseCount('users', 1);
    }

    public function test_a_link_past_its_expiry_is_refused(): void
    {
        [$school, $token] = $this->schoolWithInvite();

        $this->travel(config('schools.invite_expires_after_days') + 1)->days();

        $this->get($school->url("invite/{$token}"))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('valid', false));

        $this->post($school->url("invite/{$token}"), [
            'name' => 'Maria Santos',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertGone();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_link_one_day_inside_the_expiry_still_works(): void
    {
        [$school, $token] = $this->schoolWithInvite();

        $this->travel(config('schools.invite_expires_after_days') - 1)->days();

        $this->get($school->url("invite/{$token}"))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('valid', true));
    }

    public function test_resending_sends_a_new_email_and_kills_the_previous_link(): void
    {
        Mail::fake();

        [$school, $firstToken] = $this->schoolWithInvite();
        $superAdmin = User::factory()->create(['is_super_admin' => true]);

        $this->actingAs($superAdmin)
            ->post(route('admin.schools.invite', $school))
            ->assertRedirect();

        Mail::assertSent(
            SchoolAdminInvitation::class,
            fn (SchoolAdminInvitation $mail) => $mail->hasTo('principal@example.com')
        );

        // Back to a signed-out browser: the person following the old link is
        // not the Super Admin who just resent it.
        Auth::logout();

        // The old link is dead the moment a new one is issued, so there is
        // only ever one live invite per school.
        $this->get($school->url("invite/{$firstToken}"))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('valid', false));
    }

    public function test_the_token_is_never_stored_in_a_readable_form(): void
    {
        [$school, $token] = $this->schoolWithInvite();

        $this->assertDatabaseMissing('school_invites', ['token_hash' => $token]);
        $this->assertNotSame($token, $school->invites()->value('token_hash'));
    }

    public function test_a_token_from_one_school_does_not_work_at_another(): void
    {
        [, $token] = $this->schoolWithInvite();
        $other = School::factory()->create(['subdomain' => 'other']);

        $this->get($other->url("invite/{$token}"))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('valid', false));
    }

    public function test_someone_already_signed_in_is_not_offered_the_invite_page(): void
    {
        [$school, $token] = $this->schoolWithInvite();
        $existing = User::factory()->create(['school_id' => $school->id]);

        // Accepting signs a new account in, which is not something a person
        // who is already signed in should be doing.
        $this->actingAs($existing)
            ->get($school->url("invite/{$token}"))
            ->assertRedirect();
    }
}
