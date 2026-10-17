<?php

namespace Tests\Feature;

use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Who may act inside a school, and what they see while it is still being
 * set up.
 */
class SchoolAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_member_of_staff_can_sign_in_on_their_own_school_address(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);
        User::factory()->create([
            'email' => 'maria@example.com',
            'password' => 'a-strong-password',
            'school_id' => $school->id,
        ]);

        $this->post($school->url('login'), [
            'email' => 'maria@example.com',
            'password' => 'a-strong-password',
        ])->assertRedirect($school->url());

        $this->assertAuthenticated();
    }

    /**
     * The one case the whole per-request check exists for. In production a
     * single session cookie covers every subdomain, so a signed-in staff
     * member really can arrive at another school's address — and must not
     * get in. Proven here rather than by hand, because the browser cannot be
     * made to reproduce it locally: cookies are refused on ".localhost", so
     * each address keeps its own session and the person simply arrives
     * signed out. The production behaviour only shows up in a test.
     */
    public function test_staff_signed_in_at_one_school_are_refused_at_another(): void
    {
        $mine = School::factory()->create(['subdomain' => 'mpnhs']);
        $theirs = School::factory()->create(['subdomain' => 'other']);
        $staff = User::factory()->create(['school_id' => $mine->id]);

        $this->actingAs($staff)
            ->get($theirs->url('setup'))
            ->assertForbidden();
    }

    public function test_staff_cannot_sign_in_on_another_schools_address(): void
    {
        $mine = School::factory()->create(['subdomain' => 'mpnhs']);
        $theirs = School::factory()->create(['subdomain' => 'other']);
        User::factory()->create([
            'email' => 'maria@example.com',
            'password' => 'a-strong-password',
            'school_id' => $mine->id,
        ]);

        // Refused with the same message as a wrong password: that the account
        // exists at another school is itself not a stranger's business.
        $this->post($theirs->url('login'), [
            'email' => 'maria@example.com',
            'password' => 'a-strong-password',
        ])->assertSessionHasErrors('credentials');

        $this->assertGuest();
    }

    public function test_a_super_admin_cannot_sign_in_on_a_school_address(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);
        User::factory()->create([
            'email' => 'boss@example.com',
            'password' => 'a-strong-password',
            'is_super_admin' => true,
        ]);

        $this->post($school->url('login'), [
            'email' => 'boss@example.com',
            'password' => 'a-strong-password',
        ])->assertSessionHasErrors('credentials');

        $this->assertGuest();
    }

    public function test_a_school_account_cannot_sign_in_on_the_super_admin_address(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);
        User::factory()->create([
            'email' => 'maria@example.com',
            'password' => 'a-strong-password',
            'school_id' => $school->id,
        ]);

        $this->post(route('admin.login'), [
            'email' => 'maria@example.com',
            'password' => 'a-strong-password',
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }

    public function test_a_signed_out_visitor_is_sent_to_that_schools_own_sign_in(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);

        // Not to the Super Admin's sign-in, which is the mistake that happens
        // when the school is worked out after the auth check instead of before.
        $this->get($school->url('setup'))
            ->assertRedirect($school->url('login'));
    }

    public function test_a_school_admin_lands_on_the_setup_wizard_while_setup_is_unfinished(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);
        $admin = User::factory()->create(['school_id' => $school->id]);

        // The bare setup address knows where the admin is up to and sends
        // them there, so there is one address that is always right.
        $this->actingAs($admin)
            ->get($school->url('setup'))
            ->assertRedirect($school->url('setup/school'));

        $this->actingAs($admin)
            ->get($school->url('setup/school'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/Setup/SchoolDetails')
                ->where('step.number', 1)
                ->has('steps', 7));
    }

    public function test_every_other_screen_sends_them_back_to_setup(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);
        $admin = User::factory()->create(['school_id' => $school->id]);

        $this->actingAs($admin)
            ->get($school->url())
            ->assertRedirect($school->url('setup'));
    }

    public function test_nothing_here_makes_a_school_active(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);
        $admin = User::factory()->create(['school_id' => $school->id]);

        $this->actingAs($admin)->get($school->url('setup/school'))->assertOk();
        $this->actingAs($admin)->get($school->url())->assertRedirect();

        $this->assertTrue($school->fresh()->status->isPendingSetup());
    }

    public function test_a_school_that_is_set_up_reaches_its_own_screens(): void
    {
        $school = School::factory()->active()->create(['subdomain' => 'mpnhs']);
        $admin = User::factory()->create(['school_id' => $school->id]);

        $this->actingAs($admin)
            ->get($school->url())
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('School/Dashboard'));
    }

    public function test_signing_out_returns_to_that_schools_sign_in(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);
        $admin = User::factory()->create(['school_id' => $school->id]);

        $this->actingAs($admin)
            ->post($school->url('logout'))
            ->assertRedirect($school->url('login'));

        $this->assertGuest();
    }

    public function test_a_schools_screens_are_not_kept_by_the_browser(): void
    {
        $school = School::factory()->create(['subdomain' => 'mpnhs']);
        $admin = User::factory()->create(['school_id' => $school->id]);

        $response = $this->actingAs($admin)->get($school->url('setup/school'));

        // What stops a signed-in screen reappearing on Back after signing out.
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }
}
