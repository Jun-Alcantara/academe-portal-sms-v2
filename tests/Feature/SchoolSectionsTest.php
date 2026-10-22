<?php

namespace Tests\Feature;

use App\Enums\SchoolYearStatus;
use App\Enums\SetupStep;
use App\Models\School;
use App\Models\Section;
use App\Models\User;
use App\Setup\SyncSections;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Sections, in the wizard and on the screen that comes after it.
 *
 * The step can be skipped, so the screen is not a convenience. Without it a
 * school that skipped would have no way to ever add one.
 */
class SchoolSectionsTest extends TestCase
{
    use RefreshDatabase, SetsUpSchools;

    private function gradeLevelId(School $school, string $name): int
    {
        return $this->within($school, fn () => $school->gradeLevels()->where('name', $name)->value('id'));
    }

    /**
     * A school past setup, on its running year.
     *
     * @return array{0: School, 1: User}
     */
    private function finishedSchool(): array
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);
        $this->actingAs($admin)->post($school->url('setup/finish'));

        return [$school, $admin];
    }

    private function archive(School $school, string $gradeLevel): void
    {
        $this->within($school, fn () => $school->gradeLevels()->where('name', $gradeLevel)->update(['archived_at' => now()]));
    }

    private function section(School $school, string $name): ?Section
    {
        return $this->within($school, fn () => Section::where('name', $name)->first());
    }

    /**
     * The running year's sections, saved the way the screen saves them.
     *
     * @param  list<array<string, mixed>>  $sections
     */
    private function saveOnScreen(School $school, User $user, array $sections): TestResponse
    {
        $yearId = $this->within($school, fn () => $school->activeSchoolYear()->value('id'));

        return $this->actingAs($user)->post($school->url("sections/{$yearId}"), $this->sectionsPayload($school, $yearId, $sections));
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
                ->where('schoolYear.name', '2026-2027')
                ->has('gradeLevels', 13)
                ->has('sections', 0));

        $this->saveOnScreen($school, $admin, [
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
        ])->assertRedirect();

        $this->assertSame('Rizal', $this->within($school, fn () => Section::sole()->name));
    }

    public function test_sections_can_be_renamed_and_removed_on_that_screen(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);
        $this->actingAs($admin)->post($school->url('setup/finish'));

        $grade7 = $this->gradeLevelId($school, 'Grade 7');

        $this->saveOnScreen($school, $admin, [
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Bonifacio'],
        ]);

        $rizalId = $this->within($school, fn () => Section::where('name', 'Rizal')->value('id'));

        // Rizal renamed, Bonifacio left out, which is how removing works.
        $this->saveOnScreen($school, $admin, [
            ['id' => $rizalId, 'grade_level_id' => $grade7, 'name' => 'Mabini'],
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
        $this->saveOnScreen($mine, $myAdmin, [
            ['id' => null, 'grade_level_id' => $this->gradeLevelId($mine, 'Grade 7'), 'name' => 'Rizal'],
        ]);

        $mySectionId = $this->within($mine, fn () => Section::sole()->id);

        $theirs = $this->school(['subdomain' => 'other']);
        $this->assertNull($this->within($theirs, fn () => Section::find($mySectionId)));
    }

    // Archived grade levels, closed years and clashing names

    public function test_saving_never_removes_sections_under_an_archived_grade_level(): void
    {
        [$school, $admin] = $this->finishedSchool();
        $grade7 = $this->gradeLevelId($school, 'Grade 7');

        $this->saveOnScreen($school, $admin, [
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
            ['id' => null, 'grade_level_id' => $this->gradeLevelId($school, 'Grade 8'), 'name' => 'Luna'],
        ]);

        $this->archive($school, 'Grade 8');

        $this->actingAs($admin)
            ->get($school->url('sections'))
            ->assertInertia(fn ($page) => $page->has('gradeLevels', 12));

        // The screen no longer draws Grade 8, so its section is not posted back.
        $this->saveOnScreen($school, $admin, [
            ['id' => $this->section($school, 'Rizal')->id, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
        ])->assertSessionHasNoErrors();

        $this->assertNotNull($this->section($school, 'Luna'), 'A section under an archived level was removed for being missing.');
    }

    public function test_a_section_cannot_be_added_to_an_archived_grade_level(): void
    {
        [$school, $admin] = $this->finishedSchool();
        $grade7 = $this->gradeLevelId($school, 'Grade 7');
        $grade8 = $this->gradeLevelId($school, 'Grade 8');

        $this->saveOnScreen($school, $admin, [
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
            ['id' => null, 'grade_level_id' => $grade8, 'name' => 'Luna'],
        ])->assertSessionHasNoErrors();

        $this->archive($school, 'Grade 8');
        $rizal = $this->section($school, 'Rizal');
        $luna = $this->section($school, 'Luna');

        /*
         * Handed to the writer directly, past the screen's request, which
         * refuses these rows on its own (see SectionsByYearTest): a new
         * section there, one moved in, and the archived one changed.
         */
        $this->within($school, fn () => app(SyncSections::class)->sync($school, $school->activeSchoolYear()->firstOrFail(), [
            ['id' => null, 'grade_level_id' => $grade8, 'name' => 'Mabini'],
            ['id' => $rizal->id, 'grade_level_id' => $grade8, 'name' => 'Rizal'],
            ['id' => $luna->id, 'grade_level_id' => $grade7, 'name' => 'Renamed'],
        ]));

        $this->assertNull($this->section($school, 'Mabini'));
        $this->assertNull($this->section($school, 'Renamed'));
        $this->assertSame($grade7, $this->section($school, 'Rizal')->grade_level_id);
        $this->assertSame($grade8, $this->section($school, 'Luna')->grade_level_id);
    }

    public function test_two_sections_can_swap_names_in_one_save(): void
    {
        [$school, $admin] = $this->finishedSchool();
        $grade7 = $this->gradeLevelId($school, 'Grade 7');

        $this->saveOnScreen($school, $admin, [
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Bonifacio'],
        ]);

        $wasRizal = $this->section($school, 'Rizal')->id;
        $wasBonifacio = $this->section($school, 'Bonifacio')->id;

        $this->saveOnScreen($school, $admin, [
            ['id' => $wasRizal, 'grade_level_id' => $grade7, 'name' => 'Bonifacio'],
            ['id' => $wasBonifacio, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
        ])->assertSessionHasNoErrors();

        $this->assertSame($wasRizal, $this->section($school, 'Bonifacio')->id);
        $this->assertSame($wasBonifacio, $this->section($school, 'Rizal')->id);
    }

    public function test_a_year_closed_after_the_request_passed_is_refused_inside_the_write(): void
    {
        [$school] = $this->finishedSchool();
        $grade7 = $this->gradeLevelId($school, 'Grade 7');

        $this->within($school, function () use ($school, $grade7) {
            // Read while the year was running, then closed before the write.
            $year = $school->activeSchoolYear()->firstOrFail();
            $school->schoolYears()->whereKey($year->id)->update(['status' => SchoolYearStatus::Closed]);

            try {
                app(SyncSections::class)->sync($school, $year, [
                    ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
                ]);
                $this->fail('A closed year was written to.');
            } catch (HttpException $refused) {
                $this->assertSame(403, $refused->getStatusCode());
            }

            $this->assertSame(0, Section::count());
        });
    }

    public function test_a_grade_level_restored_after_the_request_passed_is_caught_inside_the_write(): void
    {
        [$school] = $this->finishedSchool();
        $grade7 = $this->gradeLevelId($school, 'Grade 7');

        $this->within($school, function () use ($school, $grade7) {
            $year = $school->activeSchoolYear()->firstOrFail();
            Section::factory()->create([
                'school_id' => $school->id,
                'school_year_id' => $year->id,
                'grade_level_id' => $this->gradeLevelId($school, 'Grade 8'),
                'name' => 'Luna',
            ]);

            // Drawn while Grade 8 was archived, and written after it came back.
            $drawnWith = $school->gradeLevels()->where('name', '!=', 'Grade 8')->pluck('id')->all();

            try {
                app(SyncSections::class)->sync($school, $year, [
                    ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
                ], $drawnWith);
                $this->fail('A picture drawn with other grade levels was written.');
            } catch (ValidationException $refused) {
                $this->assertSame([SyncSections::OUT_OF_DATE], $refused->errors()['sections']);
            }

            $this->assertSame(['Luna'], Section::pluck('name')->all());
        });
    }

    public function test_an_accent_variant_duplicate_returns_a_message_not_an_error(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Sections);
        $grade7 = $this->gradeLevelId($school, 'Grade 7');

        $this->actingAs($admin)->post($school->url('setup/sections'), [
            'sections' => [
                ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
                ['id' => null, 'grade_level_id' => $grade7, 'name' => ' Rizál '],
            ],
        ])->assertSessionHasErrors('sections.1.name');

        $this->assertSame(0, $this->within($school, fn () => Section::count()));
    }

    public function test_a_name_clash_the_request_missed_comes_back_as_a_message(): void
    {
        [$school] = $this->finishedSchool();
        $grade7 = $this->gradeLevelId($school, 'Grade 7');

        $this->within($school, function () use ($school, $grade7) {
            try {
                app(SyncSections::class)->sync($school, $school->activeSchoolYear()->firstOrFail(), [
                    ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
                    ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
                ]);
                $this->fail('The clash was not caught.');
            } catch (ValidationException $refused) {
                $this->assertArrayHasKey('sections', $refused->errors());
            }

            $this->assertSame(0, Section::count(), 'Half the save was kept.');
        });
    }
}
