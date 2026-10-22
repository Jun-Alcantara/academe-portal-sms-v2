<?php

namespace Tests\Feature;

use App\Enums\SchoolYearStatus;
use App\Enums\SetupStep;
use App\Models\FeeSchedule;
use App\Models\GradeLevel;
use App\Models\LevelCategory;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\TermSet;
use App\Models\User;
use App\SchoolYears\MissingTermSetRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Each school year remembers which term set every grade level group followed
 * when it started.
 *
 * The rule these tests hold is that changing a group's term set, or archiving
 * a group, only reaches years that have not started. A running or closed year
 * keeps the terms, and so the dates, it was taught on.
 *
 * The school set up here takes the ready-made setup: Kindergarten, Elementary
 * and Junior High run on Quarters, and Senior High alone runs on Semesters.
 */
class SchoolYearTermSetsTest extends TestCase
{
    use RefreshDatabase, SetsUpSchools;

    /**
     * A school that has finished setup, with 2026-2027 running.
     *
     * @return array{0: School, 1: User}
     */
    private function openSchool(): array
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);

        $this->actingAs($admin)->post($school->url('setup/finish'));

        return [$school->fresh(), $admin];
    }

    /** Add 2027-2028 with every term the school uses now dated. */
    private function addNextYear(School $school, User $admin): SchoolYear
    {
        $this->actingAs($admin)
            ->post($school->url('school-years'), $this->within($school, fn () => [
                'name' => '2027-2028',
                'starts_on' => '2027-06-01',
                'ends_on' => '2028-03-31',
                'terms' => $school->termsInUse()->map(fn ($term) => [
                    'term_id' => $term->id,
                    'starts_on' => '2027-06-01',
                    'ends_on' => '2027-08-31',
                ])->all(),
            ]))
            ->assertSessionHasNoErrors();

        return $this->yearNamed($school, '2027-2028');
    }

    private function closeYear(School $school, User $admin, SchoolYear $schoolYear): void
    {
        $this->actingAs($admin)
            ->post($school->url("school-years/{$schoolYear->id}/close"))
            ->assertSessionHasNoErrors();
    }

    private function yearNamed(School $school, string $name): SchoolYear
    {
        return $this->within($school, fn () => $school->schoolYears()->where('name', $name)->sole());
    }

    private function group(School $school, string $name): LevelCategory
    {
        return $this->within($school, fn () => $school->levelCategories()->where('name', $name)->sole());
    }

    private function level(School $school, string $name): GradeLevel
    {
        return $this->within($school, fn () => $school->gradeLevels()->where('name', $name)->sole());
    }

    /**
     * A term set the school adds after setup.
     *
     * @param  list<string>  $terms
     */
    private function newTermSet(School $school, string $name, array $terms): TermSet
    {
        return $this->within($school, fn () => TermSet::factory()->withTerms($terms)->create([
            'school_id' => $school->id,
            'name' => $name,
            'position' => 2,
        ]));
    }

    /** Move Senior High onto another term set, as the Grade levels screen will. */
    private function moveSeniorHighTo(School $school, TermSet $termSet): void
    {
        $this->within($school, fn () => $this->group($school, 'Senior High School')
            ->update(['term_set_id' => $termSet->id]));
    }

    private function archive(School $school, string $group): void
    {
        $this->within($school, fn () => $this->group($school, $group)->update(['archived_at' => now()]));
    }

    /**
     * The term set a year was recorded with, by group name.
     *
     * @return array<string, string|null>
     */
    private function recordedFor(School $school, SchoolYear $schoolYear): array
    {
        return $this->within($school, fn () => $schoolYear->levelCategoryTermSets()
            ->with(['levelCategory', 'termSet'])
            ->get()
            ->mapWithKeys(fn ($row) => [$row->levelCategory->name => $row->termSet?->name])
            ->sortKeys()
            ->all());
    }

    public function test_finishing_setup_records_each_groups_term_set_for_the_first_year(): void
    {
        [$school] = $this->openSchool();

        $this->assertSame([
            'Elementary' => 'Quarters',
            'Junior High School' => 'Quarters',
            'Kindergarten' => 'Quarters',
            'Senior High School' => 'Semesters',
        ], $this->recordedFor($school, $this->yearNamed($school, '2026-2027')));
    }

    public function test_closing_a_year_records_term_sets_for_the_year_that_starts(): void
    {
        [$school, $admin] = $this->openSchool();
        $next = $this->addNextYear($school, $admin);

        // Changed while next year is still waiting, so it is what next year starts with.
        $this->moveSeniorHighTo($school, $this->newTermSet($school, 'Trimesters', ['T1', 'T2', 'T3']));

        $this->assertSame([], $this->recordedFor($school, $next));

        $this->closeYear($school, $admin, $this->yearNamed($school, '2026-2027'));

        $this->assertSame([
            'Elementary' => 'Quarters',
            'Junior High School' => 'Quarters',
            'Kindergarten' => 'Quarters',
            'Senior High School' => 'Trimesters',
        ], $this->recordedFor($school, $next));
    }

    public function test_changing_a_groups_term_set_leaves_the_running_and_closed_years_alone(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->addNextYear($school, $admin);
        $this->closeYear($school, $admin, $this->yearNamed($school, '2026-2027'));

        $this->moveSeniorHighTo($school, $this->newTermSet($school, 'Trimesters', ['T1', 'T2', 'T3']));

        // Newest first: 2027-2028 is running, 2026-2027 is closed.
        $this->actingAs($admin)->get($school->url('school-years'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('schoolYears.0.status', 'active')
                ->where('schoolYears.0.termSets.0.name', 'Quarters')
                ->where('schoolYears.0.termSets.1.name', 'Semesters')
                ->has('schoolYears.0.termSets', 2)
                ->where('schoolYears.0.isUnfinished', false)
                ->where('schoolYears.1.status', 'closed')
                ->where('schoolYears.1.termSets.1.name', 'Semesters')
                ->has('schoolYears.1.termSets', 2)
                // A year being added follows the groups as they are now.
                ->where('termSets.1.name', 'Trimesters'));
    }

    public function test_the_running_year_resaves_with_its_original_dates_after_a_term_set_change(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->yearNamed($school, '2026-2027');
        $datesBefore = $this->within($school, fn () => $running->terms()->orderBy('term_id')
            ->get(['term_id', 'starts_on', 'ends_on'])->toArray());

        $this->moveSeniorHighTo($school, $this->newTermSet($school, 'Trimesters', ['T1', 'T2', 'T3']));

        // The year's own dates, sent back as the edit form sends them.
        $this->actingAs($admin)
            ->post($school->url("school-years/{$running->id}"), [
                'name' => '2026-2027 (revised)',
                'starts_on' => '2026-06-01',
                'ends_on' => '2027-03-31',
                'terms' => array_map(fn (array $term) => [
                    'term_id' => $term['term_id'],
                    'starts_on' => '2026-06-01',
                    'ends_on' => '2026-08-31',
                ], $datesBefore),
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-2027 (revised)', $running->fresh()->name);
        $this->assertCount(6, $datesBefore);
        $this->assertSame($datesBefore, $this->within($school, fn () => $running->terms()->orderBy('term_id')
            ->get(['term_id', 'starts_on', 'ends_on'])->toArray()));
    }

    public function test_an_upcoming_year_follows_the_new_term_set_and_shows_dates_missing(): void
    {
        [$school, $admin] = $this->openSchool();
        $next = $this->addNextYear($school, $admin);
        $trimesters = $this->newTermSet($school, 'Trimesters', ['T1', 'T2', 'T3']);

        $this->moveSeniorHighTo($school, $trimesters);

        $this->actingAs($admin)->get($school->url('school-years'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('schoolYears.0.name', '2027-2028')
                ->where('schoolYears.0.termSets.0.name', 'Quarters')
                ->where('schoolYears.0.termSets.1.name', 'Trimesters')
                ->has('schoolYears.0.termSets', 2)
                ->where('schoolYears.0.isUnfinished', true)
                // The semester dates it still holds are kept out of sight.
                ->has('schoolYears.0.terms', 4));

        // Saving the year as it now stands removes the leftover semester dates.
        $quarters = $this->within($school, fn () => $school->terms()->where('term_set_id', $this->group($school, 'Elementary')->term_set_id)->pluck('id'));
        $newTerms = $this->within($school, fn () => $trimesters->terms()->pluck('id'));

        $this->actingAs($admin)
            ->post($school->url("school-years/{$next->id}"), [
                'name' => '2027-2028',
                'starts_on' => '2027-06-01',
                'ends_on' => '2028-03-31',
                'terms' => $quarters->merge($newTerms)->map(fn (int $termId) => [
                    'term_id' => $termId,
                    'starts_on' => '2027-06-01',
                    'ends_on' => '2027-08-31',
                ])->all(),
            ])
            ->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(
            $quarters->merge($newTerms)->all(),
            $this->within($school, fn () => $next->terms()->pluck('term_id')->all()),
        );
    }

    public function test_an_archived_group_is_not_asked_for_in_a_new_year(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->archive($school, 'Senior High School');

        $this->actingAs($admin)->get($school->url('school-years'))
            ->assertInertia(fn ($page) => $page
                ->has('termSets', 1)
                ->where('termSets.0.name', 'Quarters')
                // The running year started with Senior High, so it still asks.
                ->has('schoolYears.0.termSets', 2));

        // Quarters only is now a whole year.
        $this->addNextYear($school, $admin);

        $this->assertSame(4, $this->within($school, fn () => $this->yearNamed($school, '2027-2028')->terms()->count()));
    }

    public function test_an_archived_group_with_upcoming_year_sections_is_recorded_when_that_year_starts(): void
    {
        [$school, $admin] = $this->openSchool();
        $next = $this->addNextYear($school, $admin);

        $this->within($school, fn () => Section::factory()->create([
            'school_id' => $school->id,
            'school_year_id' => $next->id,
            'grade_level_id' => $this->level($school, 'Grade 11')->id,
            'name' => 'Rizal',
        ]));

        $this->archive($school, 'Senior High School');
        // Archived with nothing under it next year, so next year leaves it out.
        $this->archive($school, 'Kindergarten');

        // Next year still has Grade 11 sections, so it still asks for semester dates.
        $this->actingAs($admin)->get($school->url('school-years'))
            ->assertInertia(fn ($page) => $page
                ->where('schoolYears.0.name', '2027-2028')
                ->where('schoolYears.0.termSets.1.name', 'Semesters')
                ->where('schoolYears.0.isUnfinished', false));

        $this->closeYear($school, $admin, $this->yearNamed($school, '2026-2027'));

        $this->assertSame([
            'Elementary' => 'Quarters',
            'Junior High School' => 'Quarters',
            'Senior High School' => 'Semesters',
        ], $this->recordedFor($school, $next));

        $this->actingAs($admin)->get($school->url('school-years'))
            ->assertInertia(fn ($page) => $page
                ->where('schoolYears.0.status', 'active')
                ->where('schoolYears.0.termSets.1.name', 'Semesters'));
    }

    public function test_an_archived_group_with_only_an_upcoming_price_list_still_counts_for_that_year(): void
    {
        [$school, $admin] = $this->openSchool();
        $next = $this->addNextYear($school, $admin);

        $this->within($school, fn () => FeeSchedule::factory()->create([
            'school_id' => $school->id,
            'school_year_id' => $next->id,
            'grade_level_id' => $this->level($school, 'Grade 12')->id,
        ]));

        $this->archive($school, 'Senior High School');

        $this->actingAs($admin)->get($school->url('school-years'))
            ->assertInertia(fn ($page) => $page
                ->where('schoolYears.0.name', '2027-2028')
                ->where('schoolYears.0.termSets.1.name', 'Semesters')
                // A year being added has no price lists yet, so it does not ask.
                ->has('termSets', 1));
    }

    public function test_a_started_year_with_no_record_fails_loudly_and_keeps_its_dates(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->yearNamed($school, '2026-2027');
        $payload = $this->schoolYearPayload($school);
        $this->within($school, fn () => $running->levelCategoryTermSets()->delete());

        $this->withoutExceptionHandling();

        $this->assertThrows(
            fn () => $this->actingAs($admin)->post($school->url("school-years/{$running->id}"), $payload),
            MissingTermSetRecord::class,
        );

        $this->assertSame(6, $this->within($school, fn () => $running->terms()->count()));
    }

    public function test_a_closed_year_with_no_record_is_refused_rather_than_failing(): void
    {
        [$school, $admin] = $this->openSchool();
        $closed = $this->yearNamed($school, '2026-2027');
        $payload = $this->schoolYearPayload($school);
        $this->within($school, function () use ($closed) {
            $closed->levelCategoryTermSets()->delete();
            $closed->update(['status' => SchoolYearStatus::Closed]);
        });

        $this->actingAs($admin)
            ->post($school->url("school-years/{$closed->id}"), $payload)
            ->assertForbidden();
    }

    public function test_leftover_dates_do_not_make_a_year_look_finished(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->addNextYear($school, $admin);

        /*
         * Two new terms in place of two semesters: next year still holds six
         * dates and now asks for six terms, but two of the six it holds are
         * for terms it no longer asks for.
         */
        $this->moveSeniorHighTo($school, $this->newTermSet($school, 'Halves', ['H1', 'H2']));

        $this->actingAs($admin)->get($school->url('school-years'))
            ->assertInertia(fn ($page) => $page
                ->where('schoolYears.0.name', '2027-2028')
                ->where('schoolYears.0.isUnfinished', true));
    }

    public function test_the_backfill_records_active_and_closed_years_only(): void
    {
        $school = School::factory()->create();
        $quarters = TermSet::factory()->create(['school_id' => $school->id]);
        $elementary = LevelCategory::factory()->create(['school_id' => $school->id, 'term_set_id' => $quarters->id]);
        $noTerms = LevelCategory::factory()->create(['school_id' => $school->id, 'name' => 'Special', 'position' => 1]);

        $closed = SchoolYear::factory()->create(['school_id' => $school->id, 'name' => '2025-2026', 'status' => SchoolYearStatus::Closed]);
        $active = SchoolYear::factory()->create(['school_id' => $school->id, 'status' => SchoolYearStatus::Active]);
        SchoolYear::factory()->create(['school_id' => $school->id, 'name' => '2027-2028', 'status' => SchoolYearStatus::Upcoming]);

        // A second school, so a year can only pick up its own school's groups.
        $other = School::factory()->create(['subdomain' => 'other']);
        $otherGroup = LevelCategory::factory()->create(['school_id' => $other->id]);
        $otherYear = SchoolYear::factory()->create(['school_id' => $other->id, 'status' => SchoolYearStatus::Active]);

        Schema::drop('school_year_level_categories');
        (require database_path('migrations/2026_10_22_045504_create_school_year_level_categories_table.php'))->up();

        $rows = DB::table('school_year_level_categories')
            ->orderBy('school_year_id')
            ->orderBy('level_category_id')
            ->get(['school_id', 'school_year_id', 'level_category_id', 'term_set_id'])
            ->map(fn ($row) => (array) $row)
            ->all();

        $this->assertSame([
            ['school_id' => $school->id, 'school_year_id' => $closed->id, 'level_category_id' => $elementary->id, 'term_set_id' => $quarters->id],
            ['school_id' => $school->id, 'school_year_id' => $closed->id, 'level_category_id' => $noTerms->id, 'term_set_id' => null],
            ['school_id' => $school->id, 'school_year_id' => $active->id, 'level_category_id' => $elementary->id, 'term_set_id' => $quarters->id],
            ['school_id' => $school->id, 'school_year_id' => $active->id, 'level_category_id' => $noTerms->id, 'term_set_id' => null],
            ['school_id' => $other->id, 'school_year_id' => $otherYear->id, 'level_category_id' => $otherGroup->id, 'term_set_id' => null],
        ], $rows);
    }
}
