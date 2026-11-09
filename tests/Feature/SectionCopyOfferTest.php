<?php

namespace Tests\Feature;

use App\Enums\SetupStep;
use App\Models\GradeLevel;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The offer to start an empty upcoming year from the running year's
 * sections.
 *
 * It is only an offer sent with the screen. The editor fills itself from it
 * and the ordinary save writes whatever is left ticked, so the running year
 * cannot be touched by it.
 *
 * The school set up here has 2026-2027 running. Where a test needs them,
 * 2025-2026 is closed and 2027-2028 is upcoming.
 */
class SectionCopyOfferTest extends TestCase
{
    use RefreshDatabase, SetsUpSchools;

    /**
     * @return array{0: School, 1: User}
     */
    private function openSchool(): array
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);

        $this->actingAs($admin)->post($school->url('setup/finish'));

        return [$school->fresh(), $admin];
    }

    private function runningYear(School $school): SchoolYear
    {
        return $this->within($school, fn () => $school->activeSchoolYear()->firstOrFail());
    }

    private function upcomingYear(School $school): SchoolYear
    {
        return $this->within($school, fn () => SchoolYear::factory()->create([
            'school_id' => $school->id,
            'name' => '2027-2028',
            'starts_on' => '2027-06-01',
            'ends_on' => '2028-03-31',
        ]));
    }

    private function level(School $school, string $name): GradeLevel
    {
        return $this->within($school, fn () => $school->gradeLevels()->where('name', $name)->sole());
    }

    private function section(School $school, SchoolYear $schoolYear, string $gradeLevel, string $name, ?User $adviser = null): Section
    {
        return $this->within($school, fn () => Section::factory()->create([
            'school_id' => $school->id,
            'school_year_id' => $schoolYear->id,
            'grade_level_id' => $this->level($school, $gradeLevel)->id,
            'name' => $name,
            'adviser_id' => $adviser?->id,
        ]));
    }

    /**
     * A year's sections as "Grade level / name", in the order they were made.
     *
     * @return list<string>
     */
    private function namesIn(School $school, SchoolYear $schoolYear): array
    {
        return $this->within($school, fn () => $schoolYear->sections()->with('gradeLevel')->orderBy('id')->get()
            ->map(fn (Section $section) => "{$section->gradeLevel->name} / {$section->name}")
            ->all());
    }

    private function open(School $school, User $user, SchoolYear $schoolYear): TestResponse
    {
        return $this->actingAs($user)->get($school->url('sections?year='.$schoolYear->id));
    }

    public function test_an_empty_upcoming_year_is_offered_this_years_sections_by_grade_level(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $upcoming = $this->upcomingYear($school);
        $teacher = $this->staffWith($school, 'Registrar');
        $this->section($school, $running, 'Grade 7', 'Rizal', $teacher);
        $this->section($school, $running, 'Grade 8', 'Luna');

        $this->open($school, $admin, $upcoming)
            ->assertInertia(fn ($page) => $page
                ->where('copyOffer.fromYearName', $running->name)
                ->has('copyOffer.sections', 2)
                ->where('copyOffer.sections.0', [
                    'grade_level_id' => $this->level($school, 'Grade 7')->id,
                    'name' => 'Rizal',
                    'adviser' => ['id' => $teacher->id, 'name' => $teacher->name, 'deactivated' => false],
                    'seats' => null,
                ])
                ->where('copyOffer.sections.1', [
                    'grade_level_id' => $this->level($school, 'Grade 8')->id,
                    'name' => 'Luna',
                    'adviser' => null,
                    'seats' => null,
                ]));
    }

    public function test_no_offer_when_the_upcoming_year_has_sections_or_for_running_and_closed_years(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $upcoming = $this->upcomingYear($school);
        $closed = $this->within($school, fn () => SchoolYear::factory()->closed()->create([
            'school_id' => $school->id,
            'name' => '2025-2026',
            'starts_on' => '2025-06-01',
            'ends_on' => '2026-03-31',
        ]));
        $this->section($school, $running, 'Grade 7', 'Rizal');

        $this->open($school, $admin, $running)->assertInertia(fn ($page) => $page->where('copyOffer', null));
        $this->open($school, $admin, $closed)->assertInertia(fn ($page) => $page->where('copyOffer', null));

        $this->section($school, $upcoming, 'Grade 8', 'Luna');
        $this->open($school, $admin, $upcoming)->assertInertia(fn ($page) => $page->where('copyOffer', null));
    }

    public function test_no_offer_when_the_running_year_has_nothing_to_copy(): void
    {
        [$school, $admin] = $this->openSchool();
        $upcoming = $this->upcomingYear($school);

        $this->open($school, $admin, $upcoming)->assertInertia(fn ($page) => $page->where('copyOffer', null));
    }

    public function test_the_offer_leaves_out_archived_levels_and_deactivated_advisers(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $upcoming = $this->upcomingYear($school);
        $gone = $this->staffWith($school, 'Registrar');
        $this->section($school, $running, 'Grade 7', 'Rizal', $gone);
        $this->section($school, $running, 'Grade 8', 'Luna');
        $this->within($school, fn () => $gone->update(['deactivated_at' => now()]));
        $this->within($school, fn () => $this->level($school, 'Grade 8')->update(['archived_at' => now()]));

        $this->open($school, $admin, $upcoming)
            ->assertInertia(fn ($page) => $page
                ->has('copyOffer.sections', 1)
                ->where('copyOffer.sections.0.name', 'Rizal')
                ->where('copyOffer.sections.0.adviser', null));
    }

    public function test_the_offer_leaves_out_the_levels_of_an_archived_group(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $upcoming = $this->upcomingYear($school);
        $this->section($school, $running, 'Grade 7', 'Rizal');
        $this->section($school, $running, 'Grade 12', 'Luna');
        $this->within($school, fn () => $this->level($school, 'Grade 12')->levelCategory->update(['archived_at' => now()]));

        $this->open($school, $admin, $upcoming)
            ->assertInertia(fn ($page) => $page
                ->has('copyOffer.sections', 1)
                ->where('copyOffer.sections.0.name', 'Rizal'));
    }

    public function test_saving_ticked_plus_new_gives_exactly_those_and_this_year_is_unchanged(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $upcoming = $this->upcomingYear($school);
        $teacher = $this->staffWith($school, 'Registrar');
        $this->section($school, $running, 'Grade 7', 'Rizal', $teacher);
        $this->section($school, $running, 'Grade 7', 'Bonifacio');
        $grade7 = $this->level($school, 'Grade 7')->id;

        // The screen sends the ticked copy and a new one, and drops the unticked row.
        $this->actingAs($admin)
            ->post($school->url("sections/{$upcoming->id}"), $this->sectionsPayload($school, $upcoming->id, [
                ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal', 'adviser_id' => $teacher->id],
                ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Mabini', 'adviser_id' => null],
            ]))
            ->assertSessionHasNoErrors();

        $this->assertSame(['Grade 7 / Rizal', 'Grade 7 / Mabini'], $this->namesIn($school, $upcoming));
        $this->assertSame(['Grade 7 / Rizal', 'Grade 7 / Bonifacio'], $this->namesIn($school, $running));
        $this->assertSame(
            $teacher->id,
            $this->within($school, fn () => $upcoming->sections()->where('name', 'Rizal')->value('adviser_id')),
        );

        // Once the year has sections, the offer is gone.
        $this->open($school, $admin, $upcoming)->assertInertia(fn ($page) => $page->where('copyOffer', null));
    }
}
