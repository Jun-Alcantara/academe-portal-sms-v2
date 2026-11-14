<?php

namespace Tests\Feature;

use App\Enums\StaffAction;
use App\Models\School;
use App\Models\StaffEvent;
use App\Models\User;
use App\Staff\Impersonation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ManagesStaff;
use Tests\TestCase;

/**
 * The Super Admin's "Log in as": a one-time link to the school's address that
 * signs them in as the person, and the way back afterwards.
 */
class SuperAdminImpersonationTest extends TestCase
{
    use ManagesStaff, RefreshDatabase;

    private School $school;

    private User $superAdmin;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = $this->openSchool();
        $this->superAdmin = User::factory()->superAdmin()->create();
        $this->cashier = $this->person($this->school, ['Cashier'], ['name' => 'Maria Santos']);
    }

    private function issueLink(User $user): string
    {
        $response = $this->actingAs($this->superAdmin)
            ->post(route('admin.schools.users.impersonate', [$this->school, $user]));

        $location = $response->headers->get('Location');
        $this->assertStringStartsWith($this->school->url('impersonate/'), (string) $location);

        return (string) $location;
    }

    public function test_the_link_signs_the_super_admin_in_as_the_person_and_it_is_logged(): void
    {
        $link = $this->issueLink($this->cashier);

        $this->get($link)->assertRedirect(route('school.dashboard'));

        $this->assertAuthenticatedAs($this->cashier);
        $this->assertSame($this->superAdmin->id, session(Impersonation::SESSION_KEY));
        $this->assertTrue(StaffEvent::query()
            ->where('subject_id', $this->cashier->id)
            ->where('action', StaffAction::SignedInAs)
            ->where('actor_id', $this->superAdmin->id)
            ->exists());
    }

    public function test_school_pages_say_who_you_are_signed_in_as(): void
    {
        $this->get($this->issueLink($this->cashier));

        $this->get($this->school->url())
            ->assertInertia(fn ($page) => $page
                ->where('auth.user.name', 'Maria Santos')
                ->where('impersonating.stopUrl', $this->school->url('impersonate/stop')));
    }

    public function test_the_link_works_only_once(): void
    {
        $link = $this->issueLink($this->cashier);

        $this->get($link);
        auth()->logout();

        $this->get($link)->assertForbidden();
        $this->assertGuest();
    }

    public function test_the_link_does_not_work_on_another_schools_address(): void
    {
        $other = $this->openSchool('other');
        $link = $this->issueLink($this->cashier);
        auth()->logout();

        $this->get(str_replace($this->school->url(), $other->url(), $link))->assertForbidden();
        $this->assertGuest();
    }

    public function test_an_invited_or_deactivated_person_cannot_be_signed_in_as(): void
    {
        $invited = $this->person($this->school, ['Cashier'], [], fn ($f) => $f->invited());
        $gone = $this->person($this->school, ['Cashier'], [], fn ($f) => $f->deactivated());

        foreach ([$invited, $gone] as $user) {
            $this->actingAs($this->superAdmin)
                ->post(route('admin.schools.users.impersonate', [$this->school, $user]))
                ->assertStatus(409);
        }
    }

    public function test_only_a_super_admin_can_ask_for_a_link(): void
    {
        $admin = $this->person($this->school, [School::ADMIN_ROLE]);

        $this->actingAs($admin)
            ->post(route('admin.schools.users.impersonate', [$this->school, $this->cashier]))
            ->assertForbidden();
    }

    public function test_the_school_page_offers_log_in_as_only_for_active_people(): void
    {
        $this->person($this->school, ['Cashier'], ['name' => 'Z Invited'], fn ($f) => $f->invited());

        $this->actingAs($this->superAdmin)
            ->get(route('admin.schools.show', $this->school))
            ->assertInertia(fn ($page) => $page
                ->where('users.0.name', 'Maria Santos')
                ->where('users.0.loginAsUrl', route('admin.schools.users.impersonate', [$this->school, $this->cashier]))
                ->where('users.1.loginAsUrl', null));
    }

    public function test_going_back_signs_out_of_the_school_and_returns_to_the_admin_school_page(): void
    {
        $this->get($this->issueLink($this->cashier));

        $this->post($this->school->url('impersonate/stop'))
            ->assertRedirect(route('admin.schools.show', $this->school));

        $this->assertGuest();
    }

    public function test_where_one_session_covers_every_address_going_back_signs_the_super_admin_in_again(): void
    {
        config(['session.domain' => '.sms-v2.test']);

        $this->get($this->issueLink($this->cashier));

        $this->post($this->school->url('impersonate/stop'));

        $this->assertAuthenticatedAs($this->superAdmin);
    }
}
