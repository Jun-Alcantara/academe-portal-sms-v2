<?php

namespace Tests\Feature;

use App\Enums\SetupStep;
use App\Models\SetupTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Starting from a ready-made setup.
 *
 * The rule that matters most here is that a school gets a COPY. Everything
 * else on this screen is convenience; that one is what lets a school rewrite
 * its own setup and what stops the Super Admin's edits reaching into schools
 * that have already opened.
 */
class SetupTemplateTest extends TestCase
{
    use RefreshDatabase, SetsUpSchools;

    public function test_the_ready_made_setup_is_offered_without_anyone_creating_it(): void
    {
        $this->template();
        [$school, $admin] = $this->schoolAt(SetupStep::Template);

        $this->actingAs($admin)
            ->get($school->url('setup/starting-point'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/Setup/StartingPoint')
                ->has('templates', 1)
                ->where('templates.0.name', 'PH K-12'));
    }

    public function test_picking_one_fills_in_the_next_two_steps_in_order(): void
    {
        [$school] = $this->schoolAt(SetupStep::TermSets);

        $this->assertSame(['Quarters', 'Semesters'], $school->termSets()->pluck('name')->all());

        $this->assertSame(
            ['Kindergarten', 'Elementary', 'Junior High School', 'Senior High School'],
            $school->levelCategories()->pluck('name')->all(),
        );

        // Senior High runs on semesters while everything below it runs on
        // quarters, which is the reason terms are set per group at all.
        $senior = $school->levelCategories()->where('name', 'Senior High School')->sole();
        $this->assertSame('Semesters', $senior->termSet->name);
        $this->assertSame(['Grade 11', 'Grade 12'], $senior->gradeLevels->pluck('name')->all());
    }

    public function test_starting_from_scratch_leaves_the_next_two_steps_empty(): void
    {
        $this->template();
        $school = $this->school();
        $admin = $this->admin($school);

        $this->actingAs($admin)->post($school->url('setup/school'), [
            'name' => $school->name,
            'prefix' => $school->prefix,
        ]);
        $this->actingAs($admin)
            ->post($school->url('setup/starting-point'), ['starting_point' => 'scratch'])
            ->assertRedirect($school->url('setup/terms'));

        $this->assertSame(0, $school->termSets()->count());
        $this->assertSame(0, $school->gradeLevels()->count());
        $this->assertSame(SetupStep::Template, $school->fresh()->setup_step);
    }

    public function test_moving_on_without_choosing_is_refused(): void
    {
        $this->template();
        $school = $this->school();
        $admin = $this->admin($school);

        $this->actingAs($admin)->post($school->url('setup/school'), [
            'name' => $school->name,
            'prefix' => $school->prefix,
        ]);

        $this->actingAs($admin)
            ->post($school->url('setup/starting-point'), [])
            ->assertSessionHasErrors('starting_point');

        // Still on step one as far as the record is concerned, so the admin
        // comes back to the choice rather than past it.
        $this->assertSame(SetupStep::SchoolDetails, $school->fresh()->setup_step);
    }

    public function test_what_was_copied_can_be_edited_without_touching_the_template(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::TermSets);

        $payload = $this->termSetsPayload($school);
        $payload[0]['name'] = 'Grading Periods';

        $this->actingAs($admin)->post($school->url('setup/terms'), ['term_sets' => $payload]);

        $this->assertSame('Grading Periods', $school->termSets()->first()->name);
        $this->assertSame('Quarters', SetupTemplate::firstOrFail()->termSets()->first()->name);
    }

    public function test_two_schools_edit_their_own_copies_without_affecting_each_other(): void
    {
        [$mine, $myAdmin] = $this->schoolAt(SetupStep::TermSets);

        $theirs = $this->school(['subdomain' => 'other']);
        $theirAdmin = $this->admin($theirs);
        $this->actingAs($theirAdmin)->post($theirs->url('setup/school'), [
            'name' => $theirs->name,
            'prefix' => $theirs->prefix,
        ]);
        $this->actingAs($theirAdmin)->post($theirs->url('setup/starting-point'), [
            'starting_point' => (string) $this->template()->id,
        ]);

        $payload = $this->termSetsPayload($mine);
        $payload[0]['name'] = 'Grading Periods';
        $this->actingAs($myAdmin)->post($mine->url('setup/terms'), ['term_sets' => $payload]);

        $this->assertSame(
            'Grading Periods',
            $this->within($mine, fn () => $mine->termSets()->first()->name),
        );
        $this->assertSame(
            'Quarters',
            $this->within($theirs, fn () => $theirs->termSets()->first()->name),
        );
    }

    public function test_changing_the_choice_replaces_what_the_first_one_left(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::TermSets);
        $this->assertGreaterThan(0, $school->gradeLevels()->count());

        $this->actingAs($admin)->post($school->url('setup/starting-point'), [
            'starting_point' => 'scratch',
        ]);

        $this->assertSame(0, $school->termSets()->count());
        $this->assertSame(0, $school->gradeLevels()->count());
    }

    public function test_pressing_on_with_the_same_choice_rebuilds_nothing(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::TermSets);

        $payload = $this->termSetsPayload($school);
        $payload[0]['name'] = 'Grading Periods';
        $this->actingAs($admin)->post($school->url('setup/terms'), ['term_sets' => $payload]);

        // Back to step two, same answer. An edit made by hand since must
        // survive. Only a change of mind replaces anything.
        $this->actingAs($admin)->post($school->url('setup/starting-point'), [
            'starting_point' => (string) $this->template()->id,
        ]);

        $this->assertSame('Grading Periods', $school->termSets()->first()->name);
    }

    public function test_the_seeder_leaves_an_edited_template_alone_when_run_again(): void
    {
        $template = $this->template();
        $template->update(['name' => 'PH K-12']);
        $template->termSets()->first()->update(['name' => 'Changed By The Super Admin']);

        $this->template();

        $this->assertSame(1, SetupTemplate::count());
        $this->assertSame('Changed By The Super Admin', $template->termSets()->first()->name);
    }
}
