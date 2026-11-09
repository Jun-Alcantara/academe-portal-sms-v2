<?php

namespace Tests\Feature;

use App\Enums\SetupStep;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\User;
use App\Setup\SyncSections;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * How many seats a section has: how many students it is meant to hold.
 *
 * Optional, a whole number of at least 1, set on the Sections screen and
 * carried over when the running year's sections are copied. The setup
 * step never sends it, so it never changes it.
 */
class SectionSeatsTest extends TestCase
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

    private function section(School $school, SchoolYear $schoolYear, string $name, ?int $seats = null): Section
    {
        return $this->within($school, fn () => Section::factory()->create([
            'school_id' => $school->id,
            'school_year_id' => $schoolYear->id,
            'grade_level_id' => $school->gradeLevels()->where('name', 'Grade 7')->value('id'),
            'name' => $name,
            'seats' => $seats,
        ]));
    }

    private function saveSeats(School $school, User $admin, Section $section, mixed $seats): TestResponse
    {
        return $this->actingAs($admin)->post(
            $school->url("sections/{$section->school_year_id}"),
            $this->sectionsPayload($school, $section->school_year_id, [[
                'id' => $section->id,
                'grade_level_id' => $section->grade_level_id,
                'name' => $section->name,
                'adviser_id' => null,
                'seats' => $seats,
            ]]),
        );
    }

    private function seatsOf(School $school, Section $section): ?int
    {
        return $this->within($school, fn () => $section->fresh()->seats);
    }

    public function test_seats_are_saved_shown_and_cleared(): void
    {
        [$school, $admin] = $this->openSchool();
        $section = $this->section($school, $this->runningYear($school), 'Rizal');

        $this->saveSeats($school, $admin, $section, 30)->assertSessionHasNoErrors();
        $this->assertSame(30, $this->seatsOf($school, $section));

        $this->actingAs($admin)
            ->get($school->url('sections'))
            ->assertInertia(fn ($page) => $page->where('sections.0.seats', 30));

        // Blank means no limit.
        $this->saveSeats($school, $admin, $section, null)->assertSessionHasNoErrors();
        $this->assertNull($this->seatsOf($school, $section));
    }

    public function test_zero_or_a_fraction_of_seats_is_refused_against_its_row(): void
    {
        [$school, $admin] = $this->openSchool();
        $section = $this->section($school, $this->runningYear($school), 'Rizal', 30);

        $this->saveSeats($school, $admin, $section, 0)->assertSessionHasErrors('sections.0.seats');
        $this->saveSeats($school, $admin, $section, 12.5)->assertSessionHasErrors('sections.0.seats');
        $this->saveSeats($school, $admin, $section, 1000)->assertSessionHasErrors('sections.0.seats');

        $this->assertSame(30, $this->seatsOf($school, $section));
    }

    public function test_a_save_that_carries_no_seats_leaves_them_as_they_were(): void
    {
        [$school] = $this->openSchool();
        $year = $this->runningYear($school);
        $section = $this->section($school, $year, 'Rizal', 30);

        // How the setup step writes: no seats key at all.
        $this->within($school, fn () => app(SyncSections::class)->sync($school, $year, [[
            'id' => $section->id,
            'grade_level_id' => $section->grade_level_id,
            'name' => 'Rizal',
        ]]));

        $this->assertSame(30, $this->seatsOf($school, $section));
    }

    public function test_changing_seats_elsewhere_makes_an_open_page_out_of_date(): void
    {
        [$school, $admin] = $this->openSchool();
        $year = $this->runningYear($school);
        $section = $this->section($school, $year, 'Rizal', 30);
        $drawnFrom = $this->within($school, fn () => app(SyncSections::class)->version($year));

        $this->saveSeats($school, $admin, $section, 35)->assertSessionHasNoErrors();

        $this->assertNotSame($drawnFrom, $this->within($school, fn () => app(SyncSections::class)->version($year)));
    }

    public function test_copying_the_running_years_sections_offers_their_seats(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->section($school, $this->runningYear($school), 'Rizal', 30);
        $upcoming = $this->within($school, fn () => SchoolYear::factory()->create([
            'school_id' => $school->id,
            'name' => '2027-2028',
            'starts_on' => '2027-06-01',
            'ends_on' => '2028-03-31',
        ]));

        $this->actingAs($admin)
            ->get($school->url("sections?year={$upcoming->id}"))
            ->assertInertia(fn ($page) => $page->where('copyOffer.sections.0.seats', 30));
    }
}
