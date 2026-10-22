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
 * Picking, changing and removing the adviser of a section.
 *
 * An adviser is anyone on the school's own staff who has not been
 * deactivated, whatever their role, and including people who were invited
 * and have not joined yet. Staff of another school can never be set, even by
 * a post the screen would not send.
 */
class SectionAdvisersTest extends TestCase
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

    private function section(School $school, SchoolYear $schoolYear, string $name, ?User $adviser = null): Section
    {
        return $this->within($school, fn () => Section::factory()->create([
            'school_id' => $school->id,
            'school_year_id' => $schoolYear->id,
            'grade_level_id' => $school->gradeLevels()->where('name', 'Grade 7')->value('id'),
            'name' => $name,
            'adviser_id' => $adviser?->id,
        ]));
    }

    /**
     * A section as the screen posts it back.
     *
     * @return array{id: int|null, grade_level_id: int, name: string, adviser_id?: int|null}
     */
    private function row(Section $section, ?int $adviserId): array
    {
        return [
            'id' => $section->id,
            'grade_level_id' => $section->grade_level_id,
            'name' => $section->name,
            'adviser_id' => $adviserId,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     */
    private function save(School $school, User $user, SchoolYear $schoolYear, array $sections): TestResponse
    {
        return $this->actingAs($user)->post($school->url("sections/{$schoolYear->id}"), $this->sectionsPayload($school, $schoolYear->id, $sections));
    }

    private function adviserOf(School $school, Section $section): ?int
    {
        return $this->within($school, fn () => $section->fresh()->adviser_id);
    }

    public function test_an_adviser_is_picked_saved_and_removed(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $section = $this->section($school, $running, 'Rizal');
        $teacher = $this->staffWith($school, 'Registrar');

        $this->save($school, $admin, $running, [$this->row($section, $teacher->id)])
            ->assertSessionHasNoErrors();
        $this->assertSame($teacher->id, $this->adviserOf($school, $section));

        $this->actingAs($admin)
            ->get($school->url('sections'))
            ->assertInertia(fn ($page) => $page
                ->where('sections.0.adviser', ['id' => $teacher->id, 'name' => $teacher->name, 'deactivated' => false]));

        $this->save($school, $admin, $running, [$this->row($section, null)])
            ->assertSessionHasNoErrors();
        $this->assertNull($this->adviserOf($school, $section));
    }

    public function test_a_save_that_carries_no_adviser_leaves_advisers_as_they_were(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $teacher = $this->staffWith($school, 'Registrar');
        $section = $this->section($school, $running, 'Rizal', $teacher);

        $this->save($school, $admin, $running, [
            ['id' => $section->id, 'grade_level_id' => $section->grade_level_id, 'name' => 'Mabini'],
        ])->assertSessionHasNoErrors();

        $this->assertSame($teacher->id, $this->adviserOf($school, $section));
    }

    public function test_everyone_not_deactivated_is_offered_including_invited_and_non_teachers(): void
    {
        [$school, $admin] = $this->openSchool();
        $cashier = $this->staffWith($school, 'Cashier');
        $invited = $this->within($school, fn () => User::factory()->invited()->create(['school_id' => $school->id]));
        $gone = $this->within($school, fn () => User::factory()->deactivated()->create(['school_id' => $school->id]));
        $elsewhere = User::factory()->create(['school_id' => School::factory()->create()->id]);

        $this->actingAs($admin)
            ->get($school->url('sections'))
            ->assertInertia(fn ($page) => $page
                ->where('advisers', function ($advisers) use ($admin, $cashier, $invited, $gone, $elsewhere) {
                    $ids = collect($advisers)->pluck('id')->all();
                    $invitedRow = collect($advisers)->firstWhere('id', $invited->id);

                    return in_array($admin->id, $ids, true)
                        && in_array($cashier->id, $ids, true)
                        && $invitedRow['invited'] === true
                        && ! in_array($gone->id, $ids, true)
                        && ! in_array($elsewhere->id, $ids, true);
                }));
    }

    public function test_a_deactivated_person_is_never_offered_or_accepted_as_a_new_adviser(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $section = $this->section($school, $running, 'Rizal');
        $gone = $this->within($school, fn () => User::factory()->deactivated()->create(['school_id' => $school->id]));

        $this->save($school, $admin, $running, [$this->row($section, $gone->id)])
            ->assertSessionHasErrors('sections.0.adviser_id');

        $this->assertNull($this->adviserOf($school, $section));
    }

    public function test_an_unchanged_adviser_who_was_deactivated_still_saves(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $teacher = $this->staffWith($school, 'Registrar');
        $section = $this->section($school, $running, 'Rizal', $teacher);
        $this->within($school, fn () => $teacher->update(['deactivated_at' => now()]));

        $this->actingAs($admin)
            ->get($school->url('sections'))
            ->assertInertia(fn ($page) => $page
                ->where('sections.0.adviser.deactivated', true)
                ->where('advisers', fn ($advisers) => ! in_array($teacher->id, collect($advisers)->pluck('id')->all(), true)));

        $this->save($school, $admin, $running, [
            ['id' => $section->id, 'grade_level_id' => $section->grade_level_id, 'name' => 'Mabini', 'adviser_id' => $teacher->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame($teacher->id, $this->adviserOf($school, $section));
        $this->assertSame('Mabini', $this->within($school, fn () => $section->fresh()->name));
    }

    public function test_staff_from_another_school_cannot_be_set_even_directly(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $section = $this->section($school, $running, 'Rizal');
        $stranger = User::factory()->create(['school_id' => School::factory()->create()->id]);

        $this->save($school, $admin, $running, [$this->row($section, $stranger->id)])
            ->assertSessionHasErrors('sections.0.adviser_id');
        $this->save($school, $admin, $running, [$this->row($section, 999999)])
            ->assertSessionHasErrors('sections.0.adviser_id');

        $this->assertNull($this->adviserOf($school, $section));
    }

    public function test_adviser_zero_for_a_section_with_no_adviser_is_refused_with_a_message(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $section = $this->section($school, $running, 'Rizal');

        // Not something the screen sends: it posts null for "No adviser".
        $this->save($school, $admin, $running, [$this->row($section, 0)])
            ->assertSessionHasErrors(['sections.0.adviser_id' => 'Choose an adviser from the people on your staff.']);

        $this->assertNull($this->adviserOf($school, $section));
    }

    public function test_a_new_section_is_saved_with_its_adviser(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $teacher = $this->staffWith($school, 'Registrar');
        $grade7 = $this->within($school, fn () => $school->gradeLevels()->where('name', 'Grade 7')->value('id'));

        $this->save($school, $admin, $running, [
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal', 'adviser_id' => $teacher->id],
        ])->assertSessionHasNoErrors();

        $this->assertSame(
            $teacher->id,
            $this->within($school, fn () => $running->sections()->where('name', 'Rizal')->value('adviser_id')),
        );
    }

    public function test_one_person_can_advise_two_sections_in_a_year(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $teacher = $this->staffWith($school, 'Registrar');
        $rizal = $this->section($school, $running, 'Rizal');
        $mabini = $this->section($school, $running, 'Mabini');

        $this->save($school, $admin, $running, [
            $this->row($rizal, $teacher->id),
            $this->row($mabini, $teacher->id),
        ])->assertSessionHasNoErrors();

        $this->assertSame($teacher->id, $this->adviserOf($school, $rizal));
        $this->assertSame($teacher->id, $this->adviserOf($school, $mabini));
    }

    public function test_a_closed_year_shows_its_advisers(): void
    {
        [$school, $admin] = $this->openSchool();
        $teacher = $this->staffWith($school, 'Registrar');
        $closed = $this->within($school, fn () => SchoolYear::factory()->closed()->create([
            'school_id' => $school->id,
            'name' => '2025-2026',
            'starts_on' => '2025-06-01',
            'ends_on' => '2026-03-31',
        ]));
        $this->section($school, $closed, 'Rizal', $teacher);
        $this->within($school, fn () => $teacher->update(['deactivated_at' => now()]));

        $this->actingAs($admin)
            ->get($school->url("sections?year={$closed->id}"))
            ->assertInertia(fn ($page) => $page
                ->where('schoolYear.allowsChanges', false)
                ->where('sections.0.adviser', ['id' => $teacher->id, 'name' => $teacher->name, 'deactivated' => true]));
    }

    public function test_an_archived_levels_sections_show_their_advisers(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $teacher = $this->staffWith($school, 'Registrar');
        $this->section($school, $running, 'Rizal', $teacher);
        $this->within($school, fn () => GradeLevel::query()->where('name', 'Grade 7')->update(['archived_at' => now()]));

        $this->actingAs($admin)
            ->get($school->url('sections'))
            ->assertInertia(fn ($page) => $page
                ->where('archivedSections.0.sections.0.adviser.id', $teacher->id));
    }
}
