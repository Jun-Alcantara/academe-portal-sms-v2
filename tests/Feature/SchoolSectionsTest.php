<?php

namespace Tests\Feature;

use App\Enums\SetupStep;
use App\Models\School;
use App\Models\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Sections, in the wizard and on the screen that comes after it.
 *
 * The step can be skipped, so the screen is not a convenience — without it a
 * school that skipped would have no way to ever add one.
 */
class SchoolSectionsTest extends TestCase
{
    use RefreshDatabase, SetsUpSchools;

    private function gradeLevelId(School $school, string $name): int
    {
        return $this->within($school, fn () => $school->gradeLevels()->where('name', $name)->value('id'));
    }

    public function test_sections_can_be_added_under_each_grade_level(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Sections);
        $grade7 = $this->gradeLevelId($school, 'Grade 7');

        $this->actingAs($admin)->post($school->url('setup/sections'), [
            'sections' => [
                ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
                ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Bonifacio'],
            ],
        ])->assertRedirect($school->url('setup/finish'));

        $sections = $this->within($school, fn () => Section::all());

        $this->assertCount(2, $sections);
        $this->assertSame(['Rizal', 'Bonifacio'], $sections->pluck('name')->all());
    }

    public function test_a_section_belongs_to_the_school_year_it_was_made_in(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Sections);
        $grade7 = $this->gradeLevelId($school, 'Grade 7');

        $this->actingAs($admin)->post($school->url('setup/sections'), [
            'sections' => [['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal']],
        ]);

        $this->within($school, function () use ($school) {
            $this->assertSame(
                $school->schoolYears()->sole()->id,
                Section::sole()->school_year_id,
            );
        });
    }

    public function test_no_adviser_is_asked_for_or_accepted(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Sections);
        $grade7 = $this->gradeLevelId($school, 'Grade 7');

        $this->actingAs($admin)
            ->get($school->url('setup/sections'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('School/Setup/Sections'))
            ->assertDontSee('adviser', false);

        // Even sent on purpose, it is not written: there is nobody to be one.
        $this->actingAs($admin)->post($school->url('setup/sections'), [
            'sections' => [[
                'id' => null,
                'grade_level_id' => $grade7,
                'name' => 'Rizal',
                'adviser_id' => $admin->id,
            ]],
        ]);

        $this->assertNull($this->within($school, fn () => Section::sole()->adviser_id));
    }

    public function test_the_step_can_be_skipped_and_setup_still_finished(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Sections);

        $this->actingAs($admin)
            ->post($school->url('setup/sections'), ['sections' => []])
            ->assertRedirect($school->url('setup/finish'));

        $this->actingAs($admin)->post($school->url('setup/finish'))->assertRedirect($school->url());

        $this->assertFalse($school->fresh()->status->isPendingSetup());
        $this->assertSame(0, $this->within($school, fn () => Section::count()));
    }

    public function test_two_sections_of_one_grade_level_cannot_share_a_name(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Sections);
        $grade7 = $this->gradeLevelId($school, 'Grade 7');

        $this->actingAs($admin)->post($school->url('setup/sections'), [
            'sections' => [
                ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
                ['id' => null, 'grade_level_id' => $grade7, 'name' => 'rizal'],
            ],
        ])->assertSessionHasErrors('sections.1.name');
    }

    // The screen after setup

    public function test_a_school_that_skipped_can_add_its_sections_afterwards(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);
        $this->actingAs($admin)->post($school->url('setup/finish'));

        $grade7 = $this->gradeLevelId($school, 'Grade 7');

        $this->actingAs($admin)
            ->get($school->url('sections'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/Sections')
                ->where('schoolYearName', '2026-2027')
                ->has('gradeLevels', 13)
                ->has('sections', 0));

        $this->actingAs($admin)->post($school->url('sections'), [
            'sections' => [['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal']],
        ])->assertRedirect();

        $this->assertSame('Rizal', $this->within($school, fn () => Section::sole()->name));
    }

    public function test_sections_can_be_renamed_and_removed_on_that_screen(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);
        $this->actingAs($admin)->post($school->url('setup/finish'));

        $grade7 = $this->gradeLevelId($school, 'Grade 7');

        $this->actingAs($admin)->post($school->url('sections'), [
            'sections' => [
                ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
                ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Bonifacio'],
            ],
        ]);

        $rizalId = $this->within($school, fn () => Section::where('name', 'Rizal')->value('id'));

        // Rizal renamed, Bonifacio left out — which is how removing works.
        $this->actingAs($admin)->post($school->url('sections'), [
            'sections' => [['id' => $rizalId, 'grade_level_id' => $grade7, 'name' => 'Mabini']],
        ]);

        $sections = $this->within($school, fn () => Section::all());

        $this->assertCount(1, $sections);
        $this->assertSame('Mabini', $sections[0]->name);
        $this->assertSame($rizalId, $sections[0]->id, 'The section was replaced rather than renamed.');
    }

    public function test_a_section_belonging_to_another_school_is_not_findable(): void
    {
        [$mine, $myAdmin] = $this->schoolAt(SetupStep::Finish);
        $this->actingAs($myAdmin)->post($mine->url('setup/finish'));
        $this->actingAs($myAdmin)->post($mine->url('sections'), [
            'sections' => [[
                'id' => null,
                'grade_level_id' => $this->gradeLevelId($mine, 'Grade 7'),
                'name' => 'Rizal',
            ]],
        ]);

        $mySectionId = $this->within($mine, fn () => Section::sole()->id);

        $theirs = $this->school(['subdomain' => 'other']);
        $this->assertNull($this->within($theirs, fn () => Section::find($mySectionId)));
    }
}
