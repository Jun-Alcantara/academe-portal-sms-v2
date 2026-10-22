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
use App\Models\User;
use App\SchoolYears\CloseSchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Archiving and restoring grade levels and groups on the Grade levels screen.
 *
 * Nothing is ever deleted: what an archived row had (sections, price lists,
 * its place in the order) is kept, and restoring it brings it back between
 * the neighbours it had.
 *
 * The school set up here takes the ready-made setup: Kindergarten (Kinder),
 * Elementary (Grades 1 to 6) and Junior High (Grades 7 to 10) on Quarters,
 * then Senior High (Grades 11 and 12) on Semesters, with 2026-2027 running.
 */
class GradeLevelArchiveTest extends TestCase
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

    private function level(School $school, string $name): GradeLevel
    {
        return $this->within($school, fn () => $school->gradeLevels()->where('name', $name)->sole());
    }

    private function group(School $school, string $name): LevelCategory
    {
        return $this->within($school, fn () => $school->levelCategories()->where('name', $name)->sole());
    }

    /** Post to a grade level's or a group's archive or restore address. */
    private function act(School $school, User $user, GradeLevel|LevelCategory $row, string $action): TestResponse
    {
        $kind = $row instanceof GradeLevel ? 'levels' : 'groups';

        return $this->actingAs($user)->post($school->url("grade-levels/{$kind}/{$row->id}/{$action}"));
    }

    /**
     * Every grade level, archived ones included, in teaching order.
     *
     * @return list<string>
     */
    private function order(School $school): array
    {
        return $this->within($school, fn () => GradeLevel::query()->inTeachingOrder()->pluck('name')->all());
    }

    /**
     * The screen's picture, in the shape it posts back.
     *
     * @return list<array{id: int, name: string, term_set_id: int|null, grade_levels: list<array{id: int, name: string}>}>
     */
    private function picture(School $school, User $user): array
    {
        $categories = $this->actingAs($user)->get($school->url('grade-levels'))->inertiaProps('categories');

        return array_map(fn (array $group) => [
            'id' => $group['id'],
            'name' => $group['name'],
            'term_set_id' => $group['term_set_id'],
            'grade_levels' => array_map(
                fn (array $level) => ['id' => $level['id'], 'name' => $level['name']],
                $group['grade_levels'],
            ),
        ], $categories);
    }

    /** Where the group of that name sits in a picture. */
    private function at(array $picture, string $group): int
    {
        return array_search($group, array_column($picture, 'name'), true);
    }

    /** Groups reversed, each with its levels reversed, and saved. */
    private function saveEverythingReversed(School $school, User $user): void
    {
        $picture = array_reverse($this->picture($school, $user));

        foreach ($picture as $index => $group) {
            $picture[$index]['grade_levels'] = array_reverse($group['grade_levels']);
        }

        $this->actingAs($user)
            ->post($school->url('grade-levels'), ['categories' => $picture])
            ->assertSessionHasNoErrors();
    }

    private function upcomingYear(School $school): SchoolYear
    {
        return $this->within($school, fn () => SchoolYear::factory()->create([
            'school_id' => $school->id,
            'name' => '2027-2028',
            'starts_on' => '2027-06-01',
            'ends_on' => '2028-03-31',
            'status' => SchoolYearStatus::Upcoming,
        ]));
    }

    public function test_a_grade_level_is_archived_and_keeps_its_sections_and_price_lists(): void
    {
        [$school, $admin] = $this->openSchool();
        $grade10 = $this->level($school, 'Grade 10');

        [$section, $priceList] = $this->within($school, function () use ($school, $grade10) {
            $running = $school->activeSchoolYear()->sole();

            return [
                Section::factory()->create(['school_year_id' => $running->id, 'grade_level_id' => $grade10->id, 'name' => 'Rizal']),
                FeeSchedule::factory()->create(['school_id' => $school->id, 'school_year_id' => $running->id, 'grade_level_id' => $grade10->id]),
            ];
        });

        $this->act($school, $admin, $grade10, 'archive')
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Grade 10 has been archived. Its sections and price lists are kept.');

        $this->within($school, function () use ($grade10, $section, $priceList) {
            $this->assertNotNull($grade10->fresh()->archived_at);
            $this->assertSame($grade10->id, $section->fresh()->grade_level_id);
            $this->assertSame($grade10->id, $priceList->fresh()->grade_level_id);
        });

        // Gone from the editor, listed apart with a way back.
        $this->actingAs($admin)
            ->get($school->url('grade-levels'))
            ->assertInertia(fn ($page) => $page
                ->has('categories.2.grade_levels', 3)
                ->where('categories.2.grade_levels.2.name', 'Grade 9')
                ->has('archivedLevels', 1)
                ->where('archivedLevels.0.name', 'Grade 10')
                ->where('archivedLevels.0.group_name', 'Junior High School')
                ->where('archivedLevels.0.restore_url', route('school.grade_levels.levels.restore', $grade10))
                ->where('archivedLevels.0.restore_refusal', null));

        $this->act($school, $admin, $grade10, 'restore')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Grade 10 has been restored, back in its place.');

        $this->assertNull($this->level($school, 'Grade 10')->archived_at);
    }

    public function test_the_screen_says_what_stays_attached_in_the_running_and_upcoming_years(): void
    {
        [$school, $admin] = $this->openSchool();
        $upcoming = $this->upcomingYear($school);
        $grade11 = $this->level($school, 'Grade 11');
        $grade12 = $this->level($school, 'Grade 12');

        $this->within($school, function () use ($school, $upcoming, $grade11, $grade12) {
            $running = $school->activeSchoolYear()->sole();

            Section::factory()->count(2)->create(['school_year_id' => $running->id, 'grade_level_id' => $grade11->id]);
            Section::factory()->create(['school_year_id' => $upcoming->id, 'grade_level_id' => $grade12->id]);
            FeeSchedule::factory()->create(['school_id' => $school->id, 'school_year_id' => $running->id, 'grade_level_id' => $grade11->id]);
        });

        $this->actingAs($admin)
            ->get($school->url('grade-levels'))
            ->assertInertia(fn ($page) => $page
                ->where('categories.3.grade_levels.0.attached', ['2 sections in 2026-2027', '1 price list in 2026-2027'])
                ->where('categories.3.grade_levels.1.attached', ['1 section in 2027-2028'])
                ->where('categories.3.attached', ['2 sections in 2026-2027', '1 price list in 2026-2027', '1 section in 2027-2028'])
                ->where('categories.3.upcoming_keeps_terms', true)
                ->where('categories.2.attached', [])
                ->where('categories.2.upcoming_keeps_terms', false));

        // Archived anyway, the upcoming year still asks for Senior High's terms.
        $this->act($school, $admin, $this->group($school, 'Senior High School'), 'archive')->assertSessionHasNoErrors();

        $semesters = $this->within($school, fn () => $school->termSets()->where('name', 'Semesters')->value('id'));

        $this->assertContains(
            $semesters,
            $this->within($school, fn () => $school->termsInUse($upcoming->fresh())->pluck('term_set_id')->all()),
        );
    }

    public function test_a_group_confirm_counts_a_level_archived_on_its_own(): void
    {
        [$school, $admin] = $this->openSchool();
        $upcoming = $this->upcomingYear($school);
        $grade12 = $this->level($school, 'Grade 12');

        $this->within($school, fn () => Section::factory()->create(['school_year_id' => $upcoming->id, 'grade_level_id' => $grade12->id]));

        $this->act($school, $admin, $grade12, 'archive')->assertSessionHasNoErrors();

        // Grade 12 left the group's levels in use, but its section is still there.
        $this->actingAs($admin)
            ->get($school->url('grade-levels'))
            ->assertInertia(fn ($page) => $page
                ->where('categories.3.attached', ['1 section in 2027-2028'])
                ->where('categories.3.upcoming_keeps_terms', true));
    }

    public function test_no_route_deletes_a_grade_level_or_group(): void
    {
        $screenRoutes = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with((string) $route->getName(), 'school.grade_levels'))
            ->mapWithKeys(fn (Route $route) => [$route->getName() => $route->methods()]);

        $this->assertEqualsCanonicalizing([
            'school.grade_levels' => ['GET', 'HEAD'],
            'school.grade_levels.save' => ['POST'],
            'school.grade_levels.levels.archive' => ['POST'],
            'school.grade_levels.levels.restore' => ['POST'],
            'school.grade_levels.groups.archive' => ['POST'],
            'school.grade_levels.groups.restore' => ['POST'],
        ], $screenRoutes->all());

        // Archiving and restoring everything that may be leaves every row in place.
        [$school, $admin] = $this->openSchool();

        $this->act($school, $admin, $this->level($school, 'Grade 3'), 'archive')->assertSessionHasNoErrors();
        $this->act($school, $admin, $this->group($school, 'Junior High School'), 'archive')->assertSessionHasNoErrors();
        $this->act($school, $admin, $this->group($school, 'Junior High School'), 'restore')->assertSessionHasNoErrors();
        $this->act($school, $admin, $this->level($school, 'Grade 3'), 'restore')->assertSessionHasNoErrors();

        $this->within($school, function () {
            $this->assertSame(13, GradeLevel::count());
            $this->assertSame(4, LevelCategory::count());
        });
    }

    public function test_an_archived_level_restores_to_its_old_place_after_a_reorder(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->act($school, $admin, $this->level($school, 'Grade 8'), 'archive')->assertSessionHasNoErrors();
        $this->saveEverythingReversed($school, $admin);
        $this->act($school, $admin, $this->level($school, 'Grade 8'), 'restore')->assertSessionHasNoErrors();

        // Back straight after Grade 7, the level it followed, wherever Grade 7 went.
        $this->assertSame([
            'Grade 12', 'Grade 11',
            'Grade 10', 'Grade 9', 'Grade 7', 'Grade 8',
            'Grade 6', 'Grade 5', 'Grade 4', 'Grade 3', 'Grade 2', 'Grade 1',
            'Kinder',
        ], $this->order($school));
    }

    public function test_archiving_a_group_archives_its_levels_and_restoring_brings_them_back_in_place(): void
    {
        [$school, $admin] = $this->openSchool();
        $elementary = $this->group($school, 'Elementary');

        $this->act($school, $admin, $elementary, 'archive')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Elementary has been archived, with its grade levels. Their sections and price lists are kept.');

        $this->within($school, function () use ($elementary) {
            $this->assertSame(0, GradeLevel::query()->inUse()->where('level_category_id', $elementary->id)->count());
            // Only the group's date is set, so its levels' own dates stay clear.
            $this->assertSame(0, GradeLevel::query()->whereNotNull('archived_at')->count());
        });

        $this->actingAs($admin)
            ->get($school->url('grade-levels'))
            ->assertInertia(fn ($page) => $page
                ->has('categories', 3)
                ->where('archivedGroups.0.name', 'Elementary')
                ->where('archivedGroups.0.grade_levels', ['Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6'])
                ->has('archivedLevels', 0));

        $this->saveEverythingReversed($school, $admin);
        $this->act($school, $admin, $elementary, 'restore')->assertSessionHasNoErrors();

        // Kindergarten stood before it, and it is back straight after Kindergarten.
        $this->assertSame([
            'Grade 12', 'Grade 11',
            'Grade 10', 'Grade 9', 'Grade 8', 'Grade 7',
            'Kinder',
            'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6',
        ], $this->order($school));
        $this->assertSame(4, $this->within($school, fn () => LevelCategory::query()->inUse()->count()));
    }

    public function test_a_level_archived_alone_inside_an_archived_group_keeps_its_place(): void
    {
        [$school, $admin] = $this->openSchool();
        $grade8 = $this->level($school, 'Grade 8');
        $juniorHigh = $this->group($school, 'Junior High School');

        $this->act($school, $admin, $grade8, 'archive')->assertSessionHasNoErrors();
        $this->act($school, $admin, $juniorHigh, 'archive')->assertSessionHasNoErrors();
        $this->saveEverythingReversed($school, $admin);
        $this->act($school, $admin, $juniorHigh, 'restore')->assertSessionHasNoErrors();

        // Archived for its own reason, Grade 8 does not come back with its group.
        $this->assertNotNull($this->level($school, 'Grade 8')->archived_at);
        $this->actingAs($admin)
            ->get($school->url('grade-levels'))
            ->assertInertia(fn ($page) => $page
                ->where('categories.2.name', 'Junior High School')
                ->where('categories.2.grade_levels.0.name', 'Grade 7')
                ->has('categories.2.grade_levels', 3)
                ->where('archivedLevels.0.name', 'Grade 8'));

        $this->act($school, $admin, $grade8, 'restore')->assertSessionHasNoErrors();

        /*
         * Nothing inside an archived group is moved, so Junior High comes back
         * in its own order with Grade 8 between Grade 7 and Grade 9. The group
         * itself goes back after Elementary, the group before it.
         */
        $this->assertSame([
            'Grade 12', 'Grade 11',
            'Grade 6', 'Grade 5', 'Grade 4', 'Grade 3', 'Grade 2', 'Grade 1',
            'Grade 7', 'Grade 8', 'Grade 9', 'Grade 10',
            'Kinder',
        ], $this->order($school));
    }

    public function test_the_last_level_of_a_group_cannot_be_archived(): void
    {
        [$school, $admin] = $this->openSchool();
        $refusal = 'Kinder is the last grade level in Kindergarten. Archive the group instead.';

        $this->actingAs($admin)
            ->get($school->url('grade-levels'))
            ->assertInertia(fn ($page) => $page
                ->where('categories.0.grade_levels.0.archive_refusal', $refusal)
                ->where('categories.1.grade_levels.0.archive_refusal', null));

        $this->act($school, $admin, $this->level($school, 'Kinder'), 'archive')
            ->assertSessionHasErrors(['archive' => $refusal]);

        $this->assertNull($this->level($school, 'Kinder')->archived_at);

        // The same holds once the others in a group have gone one by one.
        $this->act($school, $admin, $this->level($school, 'Grade 11'), 'archive')->assertSessionHasNoErrors();
        $this->act($school, $admin, $this->level($school, 'Grade 12'), 'archive')
            ->assertSessionHasErrors(['archive' => 'Grade 12 is the last grade level in Senior High School. Archive the group instead.']);
    }

    public function test_the_last_group_cannot_be_archived(): void
    {
        [$school, $admin] = $this->openSchool();

        foreach (['Kindergarten', 'Elementary', 'Junior High School'] as $name) {
            $this->act($school, $admin, $this->group($school, $name), 'archive')->assertSessionHasNoErrors();
        }

        $refusal = 'Senior High School is the last group in use. A school needs at least one grade level.';

        $this->actingAs($admin)
            ->get($school->url('grade-levels'))
            ->assertInertia(fn ($page) => $page->where('categories.0.archive_refusal', $refusal));

        $this->act($school, $admin, $this->group($school, 'Senior High School'), 'archive')
            ->assertSessionHasErrors(['archive' => $refusal]);

        $this->assertNull($this->group($school, 'Senior High School')->archived_at);
    }

    public function test_a_level_in_an_archived_group_cannot_be_restored_alone(): void
    {
        [$school, $admin] = $this->openSchool();
        $grade8 = $this->level($school, 'Grade 8');
        $juniorHigh = $this->group($school, 'Junior High School');
        $refusal = 'Grade 8 is in Junior High School, which is archived. Restore Junior High School first.';

        $this->act($school, $admin, $grade8, 'archive')->assertSessionHasNoErrors();
        $this->act($school, $admin, $juniorHigh, 'archive')->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->get($school->url('grade-levels'))
            ->assertInertia(fn ($page) => $page->where('archivedLevels.0.restore_refusal', $refusal));

        $this->act($school, $admin, $grade8, 'restore')->assertSessionHasErrors(['archive' => $refusal]);
        $this->assertNotNull($this->level($school, 'Grade 8')->archived_at);

        // A level that comes back with its group is not restored on its own either.
        $this->act($school, $admin, $this->level($school, 'Grade 9'), 'restore')
            ->assertSessionHasErrors(['archive' => 'Grade 9 comes back when Junior High School is restored.']);

        // Nor can one be archived on its own while its group is.
        $this->act($school, $admin, $this->level($school, 'Grade 9'), 'archive')
            ->assertSessionHasErrors(['archive' => 'Junior High School is archived, and Grade 9 with it.']);
        $this->assertNull($this->level($school, 'Grade 9')->archived_at);
    }

    public function test_another_schools_level_or_group_is_not_found(): void
    {
        [$school, $admin] = $this->openSchool();
        $other = $this->school(['subdomain' => 'other']);
        [$theirGroup, $theirLevel] = $this->within($other, function () use ($other) {
            $group = LevelCategory::factory()->create(['school_id' => $other->id]);

            return [$group, GradeLevel::factory()->create(['level_category_id' => $group->id])];
        });

        foreach (['archive', 'restore'] as $action) {
            $this->act($school, $admin, $theirLevel, $action)->assertNotFound();
            $this->act($school, $admin, $theirGroup, $action)->assertNotFound();
        }

        $this->within($other, function () use ($theirGroup, $theirLevel) {
            $this->assertNull($theirLevel->fresh()->archived_at);
            $this->assertNull($theirGroup->fresh()->archived_at);
        });
    }

    public function test_archive_and_restore_are_refused_without_the_permission(): void
    {
        [$school, $admin] = $this->openSchool();
        $cashier = $this->staffWith($school, 'Cashier');
        $grade3 = $this->level($school, 'Grade 3');
        $juniorHigh = $this->group($school, 'Junior High School');

        $this->act($school, $cashier, $grade3, 'archive')->assertForbidden();
        $this->act($school, $cashier, $juniorHigh, 'archive')->assertForbidden();

        $this->act($school, $admin, $grade3, 'archive')->assertSessionHasNoErrors();
        $this->act($school, $admin, $juniorHigh, 'archive')->assertSessionHasNoErrors();

        $this->act($school, $cashier, $grade3, 'restore')->assertForbidden();
        $this->act($school, $cashier, $juniorHigh, 'restore')->assertForbidden();

        $this->assertNotNull($this->level($school, 'Grade 3')->archived_at);
        $this->assertNotNull($this->group($school, 'Junior High School')->archived_at);
    }

    public function test_restoring_a_group_while_a_year_runs_records_its_term_set(): void
    {
        [$school, $admin] = $this->openSchool();
        $seniorHigh = $this->group($school, 'Senior High School');
        $upcoming = $this->upcomingYear($school);

        // Archived with nothing in 2027-2028, Senior High does not count for it when it starts.
        $this->act($school, $admin, $seniorHigh, 'archive')->assertSessionHasNoErrors();
        $this->within($school, fn () => app(CloseSchoolYear::class)->close($school, $school->activeSchoolYear()->sole()));

        $recorded = fn () => $this->within($school, fn () => $upcoming->levelCategoryTermSets()
            ->where('level_category_id', $seniorHigh->id)
            ->value('term_set_id'));

        $this->assertNull($recorded());

        $this->act($school, $admin, $seniorHigh, 'restore')
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Senior High School has been restored, back in its place.');

        $this->assertSame($seniorHigh->term_set_id, $recorded());
    }
}
