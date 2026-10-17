<?php

namespace Tests\Feature;

use App\Enums\SetupStep;
use App\Models\GradeLevel;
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
}
