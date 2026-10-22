<?php

namespace Tests\Feature;

use App\Enums\SetupStep;
use App\Models\GradeLevel;
use App\Models\LevelCategory;
use App\Models\School;
use App\Tenancy\CurrentSchool;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The order of a school's grade levels, and the thing it decides.
 *
 * This is the one piece of setup the rest of the system reads rather than
 * displays: promotion, graduation and enrollment all ask "what comes next",
 * and the answer is only ever the order set on step four. The case worth
 * proving is the hop between groups, which a per-group sort gets silently
 * wrong.
 */
class GradeLevelOrderTest extends TestCase
{
    use RefreshDatabase, SetsUpSchools;

    public function test_grade_levels_come_back_lowest_to_highest_across_groups(): void
    {
        [$school] = $this->schoolAt(SetupStep::SchoolYear);

        $this->within($school, function () {
            $this->assertSame(
                [
                    'Kinder',
                    'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6',
                    'Grade 7', 'Grade 8', 'Grade 9', 'Grade 10',
                    'Grade 11', 'Grade 12',
                ],
                GradeLevel::query()->inTeachingOrder()->pluck('name')->all(),
            );
        });
    }

    public function test_the_level_after_the_last_one_in_a_group_is_the_first_of_the_next(): void
    {
        [$school] = $this->schoolAt(SetupStep::SchoolYear);

        $this->within($school, function () {
            $grade6 = GradeLevel::where('name', 'Grade 6')->sole();

            // Elementary ends at Grade 6 and Junior High starts at Grade 7.
            // Sorting inside each group alone would answer "nothing" here.
            $this->assertSame('Grade 7', $grade6->next()?->name);
        });
    }

    public function test_the_last_level_of_all_has_nothing_after_it(): void
    {
        [$school] = $this->schoolAt(SetupStep::SchoolYear);

        $this->within($school, function () {
            $this->assertNull(GradeLevel::where('name', 'Grade 12')->sole()->next());
        });
    }

    public function test_dragging_a_group_changes_what_comes_next(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::GradeLevels);

        // The same groups, with Senior High moved above Junior High.
        $categories = $this->categoriesPayload($school);
        $senior = array_pop($categories);
        array_splice($categories, 2, 0, [$senior]);

        $this->actingAs($admin)
            ->post($school->url('setup/grade-levels'), ['categories' => $categories])
            ->assertRedirect();

        $this->within($school, function () {
            $this->assertSame('Grade 11', GradeLevel::where('name', 'Grade 6')->sole()->next()?->name);
            $this->assertSame('Grade 7', GradeLevel::where('name', 'Grade 12')->sole()->next()?->name);
        });
    }

    public function test_dragging_a_grade_level_within_its_group_changes_what_comes_next(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::GradeLevels);

        $categories = $this->categoriesPayload($school);
        // Elementary is the second group; swap Grade 1 and Grade 2.
        [$categories[1]['grade_levels'][0], $categories[1]['grade_levels'][1]] =
            [$categories[1]['grade_levels'][1], $categories[1]['grade_levels'][0]];

        $this->actingAs($admin)->post($school->url('setup/grade-levels'), ['categories' => $categories]);

        $this->within($school, function () {
            $this->assertSame('Grade 1', GradeLevel::where('name', 'Grade 2')->sole()->next()?->name);
        });
    }

    public function test_a_grade_level_dragged_into_another_group_keeps_its_identity(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::GradeLevels);

        $categories = $this->categoriesPayload($school);
        $kinderId = $categories[0]['grade_levels'][0]['id'];

        // Kinder moves out of Kindergarten and into Elementary. Whether the
        // record survives the move matters: sections hang off a grade level,
        // and a move that quietly deletes and recreates it takes them too.
        $moved = array_shift($categories);
        $categories[0]['grade_levels'] = [$moved['grade_levels'][0], ...$categories[0]['grade_levels']];

        $this->actingAs($admin)
            ->post($school->url('setup/grade-levels'), ['categories' => $categories])
            ->assertRedirect();

        $this->within($school, function () use ($kinderId) {
            $kinder = GradeLevel::find($kinderId);

            $this->assertNotNull($kinder, 'The grade level was replaced rather than moved.');
            $this->assertSame('Elementary', $kinder->levelCategory->name);
            $this->assertSame('Grade 1', $kinder->next()?->name);
        });
    }

    public function test_one_schools_grade_levels_are_never_another_schools(): void
    {
        [$mine] = $this->schoolAt(SetupStep::SchoolYear);

        $theirs = $this->school(['subdomain' => 'other']);
        $theirAdmin = $this->admin($theirs);
        $this->actingAs($theirAdmin)->post($theirs->url('setup/school'), [
            'name' => $theirs->name,
            'prefix' => $theirs->prefix,
        ]);
        $this->actingAs($theirAdmin)->post($theirs->url('setup/starting-point'), [
            'starting_point' => (string) $this->template()->id,
        ]);

        $theirGradeLevelId = $this->within($theirs, fn () => GradeLevel::query()->value('id'));

        // Asked for directly, by id, from inside the other school.
        $this->within($mine, function () use ($theirGradeLevelId) {
            $this->assertNull(GradeLevel::find($theirGradeLevelId));
        });
    }

    public function test_the_order_stays_inside_one_school_when_no_school_is_current(): void
    {
        // As in a console command or a queued job: nobody has said which
        // school this is, so nothing narrows the query but the level itself.
        app()->forgetInstance(CurrentSchool::class);

        $mine = $this->twoLevelsFor($this->school(['subdomain' => 'mine']), 0);
        $theirs = $this->twoLevelsFor($this->school(['subdomain' => 'theirs']), 1);

        $this->assertFalse(app(CurrentSchool::class)->isSet());
        $this->assertSame($mine[1]->id, $mine[0]->next()?->id);
        $this->assertNull($mine[1]->next());
        $this->assertTrue($mine[1]->isGraduating());
        $this->assertSame($theirs[1]->id, $theirs[0]->next()?->id);
        $this->assertTrue($theirs[1]->isGraduating());
    }

    /**
     * Two levels in one group of a school, the group placed at the position given.
     *
     * @return array{0: GradeLevel, 1: GradeLevel}
     */
    private function twoLevelsFor(School $school, int $groupPosition): array
    {
        $group = LevelCategory::factory()->create(['school_id' => $school->id, 'position' => $groupPosition]);

        return [
            GradeLevel::factory()->create(['level_category_id' => $group->id, 'name' => 'First', 'position' => 0]),
            GradeLevel::factory()->create(['level_category_id' => $group->id, 'name' => 'Second', 'position' => 1]),
        ];
    }

    public function test_an_archived_grade_level_is_skipped_in_the_order(): void
    {
        [$school] = $this->schoolAt(SetupStep::SchoolYear);

        $this->within($school, function () {
            $this->archiveLevel('Grade 11');

            $this->assertSame('Grade 12', $this->level('Grade 10')->next()?->name);
        });
    }

    public function test_archiving_the_last_grade_level_makes_the_one_before_it_graduate(): void
    {
        [$school] = $this->schoolAt(SetupStep::SchoolYear);

        $this->within($school, function () {
            $this->assertTrue($this->level('Grade 12')->isGraduating());
            $this->assertFalse($this->level('Grade 11')->isGraduating());

            $this->archiveLevel('Grade 12');

            $this->assertNull($this->level('Grade 11')->next());
            $this->assertTrue($this->level('Grade 11')->isGraduating());
            $this->assertFalse($this->level('Grade 12')->isGraduating());
        });
    }

    public function test_an_archived_grade_level_still_points_to_the_next_level_in_use(): void
    {
        [$school] = $this->schoolAt(SetupStep::SchoolYear);

        $this->within($school, function () {
            $this->archiveLevel('Grade 8');
            $this->archiveLevel('Grade 9');

            // A student already in Grade 8 still has somewhere to go, and
            // it is not the archived level straight after it.
            $this->assertSame('Grade 10', $this->level('Grade 8')->next()?->name);
        });
    }

    public function test_every_level_of_an_archived_group_is_skipped(): void
    {
        [$school] = $this->schoolAt(SetupStep::SchoolYear);

        $this->within($school, function () {
            LevelCategory::where('name', 'Junior High School')->sole()->update(['archived_at' => now()]);

            $grade7 = $this->level('Grade 7');

            // Only the group carries the date; its levels keep their own.
            $this->assertNull($grade7->archived_at);
            $this->assertFalse($grade7->isInUse());
            $this->assertSame('Grade 11', $this->level('Grade 6')->next()?->name);
            $this->assertSame('Grade 11', $grade7->next()?->name);
        });
    }

    public function test_in_use_can_be_combined_with_teaching_order(): void
    {
        [$school] = $this->schoolAt(SetupStep::SchoolYear);

        $this->within($school, function () use ($school) {
            $elementary = LevelCategory::where('name', 'Elementary')->sole();

            GradeLevel::factory()->archived()->create([
                'level_category_id' => $elementary->id,
                'name' => 'Grade 0',
                'position' => 0,
            ]);
            GradeLevel::factory()->create([
                'level_category_id' => LevelCategory::factory()->archived()->create([
                    'school_id' => $school->id,
                    'name' => 'College',
                    'position' => 9,
                ])->id,
                'name' => 'First Year',
            ]);
            $this->archiveLevel('Grade 2');
            LevelCategory::where('name', 'Junior High School')->sole()->update(['archived_at' => now()]);

            $this->assertSame(
                ['Kinder', 'Grade 1', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6', 'Grade 11', 'Grade 12'],
                GradeLevel::query()->inTeachingOrder()->inUse()->pluck('name')->all(),
            );
            $this->assertSame(['Kindergarten', 'Elementary', 'Senior High School'], $school->levelCategories()->inUse()->pluck('name')->all());
        });
    }

    private function level(string $name): GradeLevel
    {
        return GradeLevel::where('name', $name)->sole();
    }

    private function archiveLevel(string $name): void
    {
        $this->level($name)->update(['archived_at' => now()]);
    }
}
