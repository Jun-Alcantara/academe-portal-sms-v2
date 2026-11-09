<?php

namespace Tests\Feature;

use App\Enums\SchoolYearStatus;
use App\Enums\SetupStep;
use App\Models\GradeLevel;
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
 * The Sections screen with a school year picked on it.
 *
 * It opens on the running year. The upcoming year can be prepared before it
 * starts, a closed year is shown and never changed, and sections under an
 * archived grade level are shown apart and never posted back.
 *
 * The school set up here takes the ready-made setup, with 2026-2027 running.
 * Where a test needs them, 2025-2026 is closed and 2027-2028 is upcoming.
 */
class SectionsByYearTest extends TestCase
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

    private function closedYear(School $school): SchoolYear
    {
        return $this->within($school, fn () => SchoolYear::factory()->closed()->create([
            'school_id' => $school->id,
            'name' => '2025-2026',
            'starts_on' => '2025-06-01',
            'ends_on' => '2026-03-31',
        ]));
    }

    private function level(School $school, string $name): GradeLevel
    {
        return $this->within($school, fn () => $school->gradeLevels()->where('name', $name)->sole());
    }

    private function section(School $school, SchoolYear $schoolYear, string $gradeLevel, string $name): Section
    {
        return $this->within($school, fn () => Section::factory()->create([
            'school_id' => $school->id,
            'school_year_id' => $schoolYear->id,
            'grade_level_id' => $this->level($school, $gradeLevel)->id,
            'name' => $name,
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

    private function archive(School $school, string $gradeLevel): void
    {
        $this->within($school, fn () => $this->level($school, $gradeLevel)->update(['archived_at' => now()]));
    }

    /**
     * @param  list<array{id: int|null, grade_level_id: int, name: string}>  $sections
     */
    private function save(School $school, User $user, SchoolYear $schoolYear, array $sections): TestResponse
    {
        return $this->actingAs($user)->post($school->url("sections/{$schoolYear->id}"), $this->sectionsPayload($school, $schoolYear->id, $sections));
    }

    public function test_the_screen_opens_on_the_running_year(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $this->upcomingYear($school);
        $this->closedYear($school);

        $this->actingAs($admin)
            ->get($school->url('sections'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/Sections')
                ->where('schoolYear', [
                    'id' => $running->id,
                    'name' => '2026-2027',
                    'status' => 'active',
                    'statusLabel' => 'Active',
                    'allowsChanges' => true,
                ])
                ->where('schoolYears.0.name', '2027-2028 (Upcoming)')
                ->where('schoolYears.1.name', '2026-2027 (Active)')
                ->where('schoolYears.2.name', '2025-2026 (Closed)')
                ->where('saveUrl', $school->url("sections/{$running->id}")));
    }

    public function test_a_school_with_no_running_year_opens_on_its_newest_year(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->within($school, fn () => $this->runningYear($school)->update(['status' => SchoolYearStatus::Closed]));
        $this->closedYear($school);
        $upcoming = $this->upcomingYear($school);

        $this->actingAs($admin)
            ->get($school->url('sections'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('schoolYear.id', $upcoming->id)
                ->where('schoolYear.statusLabel', 'Upcoming'));
    }

    public function test_upcoming_and_closed_years_can_be_chosen(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->section($school, $this->runningYear($school), 'Grade 7', 'Rizal');
        $upcoming = $this->upcomingYear($school);
        $this->section($school, $upcoming, 'Grade 7', 'Mabini');
        $closed = $this->closedYear($school);

        $this->actingAs($admin)
            ->get($school->url("sections?year={$upcoming->id}"))
            ->assertInertia(fn ($page) => $page
                ->where('schoolYear.id', $upcoming->id)
                ->where('schoolYear.statusLabel', 'Upcoming')
                ->where('schoolYear.allowsChanges', true)
                ->has('sections', 1)
                ->where('sections.0.name', 'Mabini')
                ->where('saveUrl', $school->url("sections/{$upcoming->id}")));

        $this->actingAs($admin)
            ->get($school->url("sections?year={$closed->id}"))
            ->assertInertia(fn ($page) => $page
                ->where('schoolYear.id', $closed->id)
                ->where('schoolYear.statusLabel', 'Closed')
                ->where('schoolYear.allowsChanges', false)
                ->has('sections', 0));
    }

    public function test_sections_are_listed_by_grade_level_in_grade_order(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $luna = $this->section($school, $running, 'Grade 8', 'Luna');
        $rizal = $this->section($school, $running, 'Grade 7', 'Rizal');

        $inGradeOrder = $this->within($school, fn () => GradeLevel::query()->inTeachingOrder()->pluck('name')->all());

        $this->actingAs($admin)
            ->get($school->url('sections'))
            ->assertInertia(fn ($page) => $page
                ->where('gradeLevels', fn ($levels) => collect($levels)->pluck('name')->all() === $inGradeOrder)
                ->where('sections', [
                    ['id' => $luna->id, 'grade_level_id' => $luna->grade_level_id, 'name' => 'Luna', 'adviser' => null, 'seats' => null],
                    ['id' => $rizal->id, 'grade_level_id' => $rizal->grade_level_id, 'name' => 'Rizal', 'adviser' => null, 'seats' => null],
                ]));
    }

    public function test_upcoming_year_sections_are_added_renamed_and_removed(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $this->section($school, $running, 'Grade 7', 'Rizal');
        $upcoming = $this->upcomingYear($school);
        $grade7 = $this->level($school, 'Grade 7')->id;

        // The same name as this year's is fine: next year's section is its own record.
        $this->save($school, $admin, $upcoming, [
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Bonifacio'],
        ])->assertSessionHasNoErrors()->assertSessionHas('status', 'Your sections for 2027-2028 have been saved.');

        $this->assertSame(['Grade 7 / Rizal', 'Grade 7 / Bonifacio'], $this->namesIn($school, $upcoming));

        $rizal = $this->within($school, fn () => $upcoming->sections()->where('name', 'Rizal')->value('id'));

        $this->save($school, $admin, $upcoming, [
            ['id' => $rizal, 'grade_level_id' => $grade7, 'name' => 'Mabini'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Grade 7 / Mabini'], $this->namesIn($school, $upcoming));
        $this->assertSame($rizal, $this->within($school, fn () => $upcoming->sections()->sole()->id));
        $this->assertSame(['Grade 7 / Rizal'], $this->namesIn($school, $running));
    }

    public function test_running_year_sections_are_added_renamed_and_removed(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $grade7 = $this->level($school, 'Grade 7')->id;
        $grade8 = $this->level($school, 'Grade 8')->id;

        $this->save($school, $admin, $running, [
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
            ['id' => null, 'grade_level_id' => $grade8, 'name' => 'Luna'],
        ])->assertSessionHasNoErrors();

        $rizal = $this->within($school, fn () => $running->sections()->where('name', 'Rizal')->value('id'));

        $this->save($school, $admin, $running, [
            ['id' => $rizal, 'grade_level_id' => $grade7, 'name' => 'Mabini'],
            ['id' => null, 'grade_level_id' => $grade8, 'name' => 'Aguinaldo'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Grade 7 / Mabini', 'Grade 8 / Aguinaldo'], $this->namesIn($school, $running));
    }

    public function test_a_closed_year_is_readable_and_a_direct_change_is_refused(): void
    {
        [$school, $admin] = $this->openSchool();
        $closed = $this->closedYear($school);
        $rizal = $this->section($school, $closed, 'Grade 7', 'Rizal');

        $this->actingAs($admin)
            ->get($school->url("sections?year={$closed->id}"))
            ->assertInertia(fn ($page) => $page
                ->where('schoolYear.allowsChanges', false)
                ->where('sections.0.name', 'Rizal'));

        $this->save($school, $admin, $closed, [
            ['id' => $rizal->id, 'grade_level_id' => $rizal->grade_level_id, 'name' => 'Renamed'],
            ['id' => null, 'grade_level_id' => $rizal->grade_level_id, 'name' => 'Added'],
        ])->assertForbidden();

        $this->save($school, $admin, $closed, [])->assertForbidden();

        $this->assertSame(['Grade 7 / Rizal'], $this->namesIn($school, $closed));
    }

    public function test_a_duplicate_name_in_one_grade_level_and_year_is_refused_with_a_message(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $grade7 = $this->level($school, 'Grade 7')->id;

        $this->save($school, $admin, $running, [
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
            ['id' => null, 'grade_level_id' => $grade7, 'name' => ' rizál '],
        ])->assertSessionHasErrors(['sections.1.name' => 'That grade level already has a section with this name.']);

        $this->assertSame([], $this->namesIn($school, $running));

        // The same name under another grade level is a different section.
        $this->save($school, $admin, $running, [
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
            ['id' => null, 'grade_level_id' => $this->level($school, 'Grade 8')->id, 'name' => 'Rizal'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Grade 7 / Rizal', 'Grade 8 / Rizal'], $this->namesIn($school, $running));
    }

    public function test_names_in_letters_with_no_plain_form_are_told_apart(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $grade7 = $this->level($school, 'Grade 7')->id;

        $this->save($school, $admin, $running, [
            ['id' => null, 'grade_level_id' => $grade7, 'name' => '一'],
            ['id' => null, 'grade_level_id' => $grade7, 'name' => '二'],
            ['id' => null, 'grade_level_id' => $grade7, 'name' => '日本'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Grade 7 / 一', 'Grade 7 / 二', 'Grade 7 / 日本'], $this->namesIn($school, $running));

        // The same name twice is still the same name.
        $this->save($school, $admin, $running, [
            ['id' => null, 'grade_level_id' => $grade7, 'name' => '一'],
            ['id' => null, 'grade_level_id' => $grade7, 'name' => ' 一 '],
        ])->assertSessionHasErrors(['sections.1.name' => 'That grade level already has a section with this name.']);
    }

    public function test_a_saved_section_named_twice_in_one_picture_is_refused(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $rizal = $this->section($school, $running, 'Grade 7', 'Rizal');

        $this->save($school, $admin, $running, [
            ['id' => $rizal->id, 'grade_level_id' => $rizal->grade_level_id, 'name' => 'Mabini'],
            ['id' => $rizal->id, 'grade_level_id' => $rizal->grade_level_id, 'name' => 'Bonifacio'],
        ])->assertSessionHasErrors(['sections.1.id' => SyncSections::OUT_OF_DATE]);

        $this->assertSame(['Grade 7 / Rizal'], $this->namesIn($school, $running));
    }

    public function test_an_empty_section_name_is_refused_on_the_screen(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $rizal = $this->section($school, $running, 'Grade 7', 'Rizal');

        // Clearing a saved section's name does not remove it.
        $this->save($school, $admin, $running, [
            ['id' => $rizal->id, 'grade_level_id' => $rizal->grade_level_id, 'name' => ''],
        ])->assertSessionHasErrors(['sections.0.name' => 'Give every section a name.']);

        $this->save($school, $admin, $running, [
            ['id' => $rizal->id, 'grade_level_id' => $rizal->grade_level_id, 'name' => 'Rizal'],
            ['id' => null, 'grade_level_id' => $rizal->grade_level_id, 'name' => '   '],
        ])->assertSessionHasErrors(['sections.1.name' => 'Give every section a name.']);

        $this->assertSame(['Grade 7 / Rizal'], $this->namesIn($school, $running));
    }

    public function test_saving_one_year_leaves_every_other_year_unchanged(): void
    {
        [$school, $admin] = $this->openSchool();
        $closed = $this->closedYear($school);
        $running = $this->runningYear($school);
        $upcoming = $this->upcomingYear($school);
        $this->section($school, $closed, 'Grade 7', 'Luna');
        $rizal = $this->section($school, $running, 'Grade 7', 'Rizal');
        $this->section($school, $upcoming, 'Grade 7', 'Mabini');

        // Emptying next year touches neither this year nor last year.
        $this->save($school, $admin, $upcoming, [])->assertSessionHasNoErrors();

        $this->assertSame([], $this->namesIn($school, $upcoming));
        $this->assertSame(['Grade 7 / Rizal'], $this->namesIn($school, $running));
        $this->assertSame(['Grade 7 / Luna'], $this->namesIn($school, $closed));

        // A section of this year named in next year's picture is refused, not moved across.
        $this->save($school, $admin, $upcoming, [
            ['id' => $rizal->id, 'grade_level_id' => $rizal->grade_level_id, 'name' => 'Moved'],
        ])->assertSessionHasErrors('sections.0.id');

        $this->assertSame([], $this->namesIn($school, $upcoming));
        $this->assertSame(['Grade 7 / Rizal'], $this->namesIn($school, $running));
    }

    public function test_another_schools_year_is_ignored_on_read_and_not_found_on_write(): void
    {
        [$mine, $admin] = $this->openSchool();
        $myRunning = $this->runningYear($mine);

        $theirs = $this->school(['subdomain' => 'other']);
        $theirYear = $this->within($theirs, fn () => SchoolYear::factory()->create([
            'school_id' => $theirs->id,
            'name' => 'Not yours',
        ]));

        $this->actingAs($admin)
            ->get($mine->url("sections?year={$theirYear->id}"))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('schoolYear.id', $myRunning->id)
                ->where('schoolYears', fn ($years) => collect($years)->pluck('id')->all() === [$myRunning->id]));

        $this->save($mine, $admin, $theirYear, [
            ['id' => null, 'grade_level_id' => $this->level($mine, 'Grade 7')->id, 'name' => 'Rizal'],
        ])->assertNotFound();

        $this->assertSame(0, $this->within($theirs, fn () => Section::count()));
        $this->assertSame([], $this->namesIn($mine, $myRunning));
    }

    public function test_an_archived_level_is_not_offered_but_its_sections_still_show(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $this->section($school, $running, 'Grade 7', 'Rizal');
        $luna = $this->section($school, $running, 'Grade 8', 'Luna');
        $mabini = $this->section($school, $running, 'Grade 11', 'Mabini');
        $grade8 = $this->level($school, 'Grade 8');
        $grade11 = $this->level($school, 'Grade 11');

        $this->archive($school, 'Grade 8');
        // A level whose group is archived is not in use either.
        $this->within($school, fn () => $school->levelCategories()->where('name', 'Senior High School')->update(['archived_at' => now()]));

        $this->actingAs($admin)
            ->get($school->url('sections'))
            ->assertInertia(fn ($page) => $page
                ->where('gradeLevels', fn ($levels) => collect($levels)->pluck('name')->intersect(['Grade 8', 'Grade 11', 'Grade 12'])->isEmpty())
                ->has('sections', 1)
                ->where('sections.0.name', 'Rizal')
                ->where('archivedSections', [
                    ['id' => $grade8->id, 'name' => 'Grade 8', 'sections' => [['id' => $luna->id, 'name' => 'Luna', 'adviser' => null, 'seats' => null]]],
                    ['id' => $grade11->id, 'name' => 'Grade 11', 'sections' => [['id' => $mabini->id, 'name' => 'Mabini', 'adviser' => null, 'seats' => null]]],
                ]));

        // Not offered means not accepted either, however the post was made.
        $this->save($school, $admin, $running, [
            ['id' => null, 'grade_level_id' => $grade8->id, 'name' => 'Aguinaldo'],
        ])->assertSessionHasErrors('sections.0.grade_level_id');

        $this->assertSame(
            ['Grade 7 / Rizal', 'Grade 8 / Luna', 'Grade 11 / Mabini'],
            $this->namesIn($school, $running),
        );
    }

    public function test_a_year_with_archived_level_sections_saves_its_visible_picture_and_leaves_them_unchanged(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $this->section($school, $running, 'Grade 7', 'Rizal');
        $luna = $this->section($school, $running, 'Grade 8', 'Luna');
        $this->archive($school, 'Grade 8');

        // What the screen holds, renamed and posted back as it would be.
        $picture = $this->actingAs($admin)->get($school->url('sections'))->inertiaProps('sections');
        $picture[0]['name'] = 'Mabini';

        $this->save($school, $admin, $running, $picture)->assertSessionHasNoErrors();

        $this->assertSame(['Grade 7 / Mabini', 'Grade 8 / Luna'], $this->namesIn($school, $running));

        // A section under the archived level, named by hand, is refused rather than changed.
        $this->save($school, $admin, $running, [
            ...$picture,
            ['id' => $luna->id, 'grade_level_id' => $this->level($school, 'Grade 7')->id, 'name' => 'Luna'],
        ])->assertSessionHasErrors('sections.1.id');

        $this->assertSame(['Grade 7 / Mabini', 'Grade 8 / Luna'], $this->namesIn($school, $running));
    }

    public function test_a_page_drawn_before_a_grade_level_was_restored_is_refused_and_keeps_its_sections(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $this->section($school, $running, 'Grade 7', 'Rizal');
        $this->section($school, $running, 'Grade 8', 'Luna');
        $grade8 = $this->level($school, 'Grade 8');
        $this->archive($school, 'Grade 8');

        // The page as it was drawn while Grade 8 was archived: Luna is shown apart and never held.
        $page = $this->actingAs($admin)->get($school->url('sections'))->inertiaProps();
        $picture = $page['sections'];
        $picture[0]['name'] = 'Mabini';

        // Grade 8 is restored elsewhere, say in another tab.
        $this->actingAs($admin)
            ->post($school->url("grade-levels/levels/{$grade8->id}/restore"))
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->post($school->url("sections/{$running->id}"), [
            'grade_level_ids' => collect($page['gradeLevels'])->pluck('id')->all(),
            'sections_version' => $page['sectionsVersion'],
            'sections' => $picture,
        ])->assertSessionHasErrors(['sections' => SyncSections::OUT_OF_DATE]);

        // A post that does not say what it was drawn with is not taken on trust either.
        $this->actingAs($admin)->post($school->url("sections/{$running->id}"), ['sections' => $picture])
            ->assertSessionHasErrors('grade_level_ids');

        $this->assertSame(['Grade 7 / Rizal', 'Grade 8 / Luna'], $this->namesIn($school, $running));

        // Drawn again, Luna is on the page, and the same change saves.
        $picture = $this->actingAs($admin)->get($school->url('sections'))->inertiaProps('sections');
        $picture[0]['name'] = 'Mabini';

        $this->save($school, $admin, $running, $picture)->assertSessionHasNoErrors();

        $this->assertSame(['Grade 7 / Mabini', 'Grade 8 / Luna'], $this->namesIn($school, $running));
    }

    public function test_a_closed_year_shows_sections_under_an_archived_level(): void
    {
        [$school, $admin] = $this->openSchool();
        $closed = $this->closedYear($school);
        $this->section($school, $closed, 'Grade 7', 'Rizal');
        $luna = $this->section($school, $closed, 'Grade 8', 'Luna');
        $this->archive($school, 'Grade 8');

        $this->actingAs($admin)
            ->get($school->url("sections?year={$closed->id}"))
            ->assertInertia(fn ($page) => $page
                ->where('schoolYear.allowsChanges', false)
                ->where('sections.0.name', 'Rizal')
                ->where('archivedSections', [
                    ['id' => $luna->grade_level_id, 'name' => 'Grade 8', 'sections' => [['id' => $luna->id, 'name' => 'Luna', 'adviser' => null, 'seats' => null]]],
                ]));
    }

    public function test_without_the_permission_sections_are_refused(): void
    {
        [$school] = $this->openSchool();
        $running = $this->runningYear($school);
        $cashier = $this->staffWith($school, 'Cashier');

        $this->actingAs($cashier)->get($school->url('sections'))->assertRedirect($school->url());

        $this->save($school, $cashier, $running, [
            ['id' => null, 'grade_level_id' => $this->level($school, 'Grade 7')->id, 'name' => 'Rizal'],
        ])->assertForbidden();

        $this->assertSame([], $this->namesIn($school, $running));
    }

    /**
     * Two tabs of the Sections screen open on the same year. Each post
     * carries the version of the sections its page was drawn from.
     *
     * @return array{0: string, 1: list<array<string, mixed>>}
     */
    private function drawPage(School $school, User $user, SchoolYear $schoolYear): array
    {
        $page = $this->actingAs($user)->get($school->url("sections?year={$schoolYear->id}"))->inertiaProps();

        return [$page['sectionsVersion'], $page['sections']];
    }

    /**
     * @param  list<array<string, mixed>>  $sections
     */
    private function saveFrom(School $school, User $user, SchoolYear $schoolYear, string $version, array $sections): TestResponse
    {
        return $this->actingAs($user)->post($school->url("sections/{$schoolYear->id}"), [
            'grade_level_ids' => $this->within($school, fn () => $school->gradeLevels()->inUse()->pluck('grade_levels.id')->all()),
            'sections_version' => $version,
            'sections' => $sections,
        ]);
    }

    public function test_a_page_left_open_while_a_section_was_added_elsewhere_is_refused_and_keeps_that_section(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $this->section($school, $running, 'Grade 7', 'Rizal');
        $grade7 = $this->level($school, 'Grade 7')->id;

        [$firstVersion, $firstPicture] = $this->drawPage($school, $admin, $running);
        [$secondVersion, $secondPicture] = $this->drawPage($school, $admin, $running);

        // The second tab adds Mabini.
        $this->saveFrom($school, $admin, $running, $secondVersion, [
            ...$secondPicture,
            ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Mabini'],
        ])->assertSessionHasNoErrors();

        // The first tab never saw Mabini, so its picture would remove it.
        $firstPicture[0]['name'] = 'Bonifacio';

        $this->saveFrom($school, $admin, $running, $firstVersion, $firstPicture)
            ->assertSessionHasErrors(['sections' => SyncSections::OUT_OF_DATE]);

        $this->assertSame(['Grade 7 / Rizal', 'Grade 7 / Mabini'], $this->namesIn($school, $running));

        // Reloaded, the same change saves and Mabini stays.
        [$version, $picture] = $this->drawPage($school, $admin, $running);
        $picture[0]['name'] = 'Bonifacio';

        $this->saveFrom($school, $admin, $running, $version, $picture)->assertSessionHasNoErrors();

        $this->assertSame(['Grade 7 / Bonifacio', 'Grade 7 / Mabini'], $this->namesIn($school, $running));
    }

    public function test_a_page_left_open_while_a_section_was_renamed_or_given_an_adviser_elsewhere_is_refused(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $rizal = $this->section($school, $running, 'Grade 7', 'Rizal');
        [$version, $picture] = $this->drawPage($school, $admin, $running);

        $this->within($school, fn () => $rizal->update(['name' => 'Mabini']));

        $this->saveFrom($school, $admin, $running, $version, $picture)
            ->assertSessionHasErrors(['sections' => SyncSections::OUT_OF_DATE]);

        [$version, $picture] = $this->drawPage($school, $admin, $running);

        $this->within($school, fn () => $rizal->update(['adviser_id' => $admin->id]));

        $this->saveFrom($school, $admin, $running, $version, $picture)
            ->assertSessionHasErrors(['sections' => SyncSections::OUT_OF_DATE]);

        $this->within($school, function () use ($rizal, $admin) {
            $this->assertSame('Mabini', $rizal->fresh()->name);
            $this->assertSame($admin->id, $rizal->fresh()->adviser_id);
        });
    }

    public function test_a_save_that_does_not_say_which_sections_it_was_drawn_from_is_refused(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $this->section($school, $running, 'Grade 7', 'Rizal');

        $this->actingAs($admin)->post($school->url("sections/{$running->id}"), [
            'grade_level_ids' => $this->within($school, fn () => $school->gradeLevels()->inUse()->pluck('grade_levels.id')->all()),
            'sections' => [],
        ])->assertSessionHasErrors('sections_version');

        $this->assertSame(['Grade 7 / Rizal'], $this->namesIn($school, $running));
    }

    public function test_another_years_sections_changing_does_not_make_this_page_out_of_date(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->runningYear($school);
        $upcoming = $this->upcomingYear($school);
        $this->section($school, $running, 'Grade 7', 'Rizal');
        [$version, $picture] = $this->drawPage($school, $admin, $running);

        $this->section($school, $upcoming, 'Grade 7', 'Mabini');
        $picture[0]['name'] = 'Bonifacio';

        $this->saveFrom($school, $admin, $running, $version, $picture)->assertSessionHasNoErrors();

        $this->assertSame(['Grade 7 / Bonifacio'], $this->namesIn($school, $running));
    }
}
