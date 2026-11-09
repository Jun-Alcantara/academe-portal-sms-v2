<?php

namespace Tests\Feature;

use App\Enums\SetupStep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Moving through setup: where the admin lands, what they are allowed to open,
 * and what is still there when they come back.
 */
class SchoolSetupWizardTest extends TestCase
{
    use RefreshDatabase, SetsUpSchools;

    public function test_the_setup_address_sends_the_admin_to_the_step_they_are_up_to(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::TermSets);

        $this->actingAs($admin)
            ->get($school->url('setup'))
            ->assertRedirect($school->url('setup/terms'));
    }

    public function test_a_brand_new_school_starts_at_the_first_step(): void
    {
        $school = $this->school();

        $this->actingAs($this->admin($school))
            ->get($school->url('setup'))
            ->assertRedirect($school->url('setup/school'));
    }

    public function test_the_wizard_says_which_step_this_is_and_how_many_there_are(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::TermSets);

        $this->actingAs($admin)
            ->get($school->url('setup/terms'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('step.number', 3)
                ->where('step.total', 7)
                ->has('steps', 7));
    }

    public function test_a_step_further_on_than_the_admin_has_reached_cannot_be_opened(): void
    {
        $school = $this->school();

        // Typed straight into the address bar, with nothing set up at all.
        $this->actingAs($this->admin($school))
            ->get($school->url('setup/school-year'))
            ->assertRedirect($school->url('setup'));
    }

    public function test_saving_a_step_further_on_is_refused_too(): void
    {
        $school = $this->school();

        // Not merely hidden on the screen: posted directly, it is still
        // refused, because the guard is on the way into the request.
        $this->actingAs($this->admin($school))
            ->post($school->url('setup/terms'), ['term_sets' => []])
            ->assertRedirect($school->url('setup'));

        $this->assertSame(0, $school->termSets()->count());
    }

    public function test_a_finished_step_can_be_opened_again_and_changed(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::SchoolYear);

        $this->actingAs($admin)
            ->get($school->url('setup/school'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('School/Setup/SchoolDetails'));

        $this->actingAs($admin)
            ->post($school->url('setup/school'), [
                'name' => 'A Corrected Name',
                'prefix' => $school->prefix,
            ])
            ->assertRedirect();

        $this->assertSame('A Corrected Name', $school->fresh()->name);
    }

    public function test_going_back_does_not_undo_the_steps_after_it(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::SchoolYear);

        $this->actingAs($admin)->post($school->url('setup/school'), [
            'name' => 'A Corrected Name',
            'prefix' => $school->prefix,
        ]);

        // Still on step five, not sent back to step two.
        $this->assertSame(SetupStep::GradeLevels, $school->fresh()->setup_step);
        $this->assertGreaterThan(0, $school->fresh()->gradeLevels()->count());
    }

    public function test_signing_out_part_way_through_comes_back_to_the_same_place(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::GradeLevels);
        $termSetCount = $school->termSets()->count();

        $this->actingAs($admin)->post($school->url('logout'));
        $this->assertGuest();

        $this->actingAs($admin)
            ->get($school->url('setup'))
            ->assertRedirect($school->url('setup/grade-levels'));

        $this->assertSame($termSetCount, $school->fresh()->termSets()->count());
    }

    public function test_every_other_screen_in_the_school_returns_to_the_wizard(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::TermSets);

        $this->actingAs($admin)->get($school->url())->assertRedirect($school->url('setup'));
        $this->actingAs($admin)->get($school->url('sections'))->assertRedirect($school->url('setup'));
    }

    public function test_a_signed_out_visitor_cannot_reach_any_of_it(): void
    {
        $school = $this->school();

        $this->get($school->url('setup/school'))->assertRedirect($school->url('login'));
        $this->post($school->url('setup/terms'), [])->assertRedirect($school->url('login'));
    }

    public function test_each_step_says_roughly_how_long_it_takes_and_shows_its_picture(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::TermSets);

        $this->actingAs($admin)
            ->get($school->url('setup/terms'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('step.minutes', SetupStep::TermSets->minutes())
                ->where('step.illustration', '/images/setup/terms.svg'));
    }

    public function test_every_step_has_a_picture_that_is_actually_there(): void
    {
        foreach (SetupStep::cases() as $step) {
            $this->assertFileExists(public_path(ltrim($step->illustration(), '/')), $step->label());
        }
    }

    public function test_saving_a_step_leaves_a_short_friendly_note(): void
    {
        $school = $this->school();

        $this->actingAs($this->admin($school))
            ->post($school->url('setup/school'), [
                'name' => $school->name,
                'prefix' => $school->prefix,
            ])
            ->assertRedirect($school->url('setup/starting-point'))
            ->assertSessionHas('status', SetupStep::SchoolDetails->savedMessage());
    }
}
