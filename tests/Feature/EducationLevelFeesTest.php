<?php

namespace Tests\Feature;

use App\Enums\SetupStep;
use App\Models\FeeItem;
use App\Models\PaymentPlan;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Fees set once for a whole education level, such as all of Elementary.
 *
 * Every grade level under it is charged them, exactly as the education
 * level has them, and cannot change them on its own. A grade level can
 * still be charged extras of its own on top.
 */
class EducationLevelFeesTest extends TestCase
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

    private function addItem(School $school, User $admin, string $name): FeeItem
    {
        $this->actingAs($admin)->post($school->url('fees/items'), ['items' => [[
            'id' => null,
            'name' => $name,
            'fee_category_id' => null,
            'base_price_centavos' => 100000,
            'options' => [],
        ]]]);

        return $this->within($school, fn () => $school->feeItems()->reorder('id', 'desc')->firstOrFail());
    }

    private function addPlan(School $school, User $admin, string $name): PaymentPlan
    {
        $this->actingAs($admin)->post($school->url('fees/plans'), ['plans' => [[
            'id' => null,
            'name' => $name,
            'payments' => [['id' => null, 'name' => 'Upon enrollment']],
        ]]]);

        return $this->within($school, fn () => $school->paymentPlans()->reorder('id', 'desc')->firstOrFail());
    }

    private function gradeLevel(School $school, string $name): int
    {
        return $this->within($school, fn () => $school->gradeLevels()->where('name', $name)->value('id'));
    }

    private function group(School $school, string $name): int
    {
        return $this->within($school, fn () => $school->levelCategories()->where('name', $name)->value('id'));
    }

    private function activeYear(School $school): SchoolYear
    {
        return $this->within($school, fn () => $school->activeSchoolYear()->firstOrFail());
    }

    /**
     * Save, the way the screen does: grade level rows and education level
     * rows in one request.
     *
     * @param  list<array<string, mixed>>  $levelRows
     * @param  list<array<string, mixed>>  $rows
     */
    private function save(School $school, User $admin, array $levelRows, array $rows = [], ?SchoolYear $year = null): TestResponse
    {
        $shape = fn (array $row) => ['fee_item_option_id' => null, 'remove' => false, 'prices' => [], ...$row];

        return $this->actingAs($admin)->post($school->url('fees/schedule'), [
            'school_year_id' => ($year ?? $this->activeYear($school))->id,
            'rows' => array_map($shape, $rows),
            'level_rows' => array_map($shape, $levelRows),
        ]);
    }

    /**
     * What one grade level is charged in the year, as enrollment reads it.
     *
     * @return array<string, array<int, int>>
     */
    private function gradeList(School $school, User $admin, string $gradeLevel, ?SchoolYear $year = null): array
    {
        $url = $year === null ? 'fees/schedule' : "fees/schedule?year={$year->id}";
        $schedules = $this->actingAs($admin)->get($school->url($url))->inertiaProps('schedules');

        return data_get($schedules, (string) $this->gradeLevel($school, $gradeLevel), []);
    }

    public function test_the_screen_offers_each_education_level_in_use(): void
    {
        [$school, $admin] = $this->openSchool();

        $names = collect($this->actingAs($admin)->get($school->url('fees/schedule'))->inertiaProps('educationLevels'))
            ->pluck('name')
            ->all();

        $this->assertSame(['Kindergarten', 'Elementary', 'Junior High School', 'Senior High School'], $names);
    }

    public function test_an_education_level_fee_is_charged_to_every_grade_level_under_it(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');

        $this->save($school, $admin, [[
            'level_category_id' => $this->group($school, 'Elementary'),
            'fee_item_id' => $tuition->id,
            'paid_upon_enrollment' => true,
            'prices' => [$cash->id => 2000000],
        ]])->assertSessionHasNoErrors();

        foreach (['Grade 1', 'Grade 6'] as $grade) {
            $this->assertSame([$cash->id => 2000000], $this->gradeList($school, $admin, $grade)["{$tuition->id}:"]);
        }

        // Only Elementary.
        $this->assertSame([], $this->gradeList($school, $admin, 'Grade 7'));

        $upfront = $this->actingAs($admin)->get($school->url('fees/schedule'))->inertiaProps('upfront');
        $this->assertSame(["{$tuition->id}:"], $upfront[$this->gradeLevel($school, 'Grade 3')]);
    }

    public function test_a_grade_level_cannot_change_a_fee_its_education_level_sets(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');

        $this->save($school, $admin, [[
            'level_category_id' => $this->group($school, 'Elementary'),
            'fee_item_id' => $tuition->id,
            'prices' => [$cash->id => 2000000],
        ]]);

        $this->save($school, $admin, [], [
            ['grade_level_id' => $this->gradeLevel($school, 'Grade 3'), 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1]],
            ['grade_level_id' => $this->gradeLevel($school, 'Grade 4'), 'fee_item_id' => $tuition->id, 'remove' => true],
        ]);

        $this->assertSame([$cash->id => 2000000], $this->gradeList($school, $admin, 'Grade 3')["{$tuition->id}:"]);
        $this->assertArrayHasKey("{$tuition->id}:", $this->gradeList($school, $admin, 'Grade 4'));
    }

    public function test_a_grade_level_can_still_be_charged_extras_of_its_own(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $books = $this->addItem($school, $admin, 'Grade 1 Books');
        $cash = $this->addPlan($school, $admin, 'Cash');

        $this->save($school, $admin, [[
            'level_category_id' => $this->group($school, 'Elementary'),
            'fee_item_id' => $tuition->id,
            'prices' => [$cash->id => 2000000],
        ]], [[
            'grade_level_id' => $this->gradeLevel($school, 'Grade 1'),
            'fee_item_id' => $books->id,
            'prices' => [$cash->id => 50000],
        ]]);

        $this->assertSame(
            ["{$tuition->id}:", "{$books->id}:"],
            array_keys($this->gradeList($school, $admin, 'Grade 1')),
        );
        $this->assertSame(["{$tuition->id}:"], array_keys($this->gradeList($school, $admin, 'Grade 2')));
    }

    public function test_changing_or_removing_an_education_level_fee_changes_every_grade_level(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $books = $this->addItem($school, $admin, 'Grade 1 Books');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $monthly = $this->addPlan($school, $admin, 'Monthly');
        $elementary = $this->group($school, 'Elementary');

        $this->save($school, $admin, [[
            'level_category_id' => $elementary,
            'fee_item_id' => $tuition->id,
            'prices' => [$cash->id => 2000000, $monthly->id => 2200000],
        ]], [[
            'grade_level_id' => $this->gradeLevel($school, 'Grade 1'),
            'fee_item_id' => $books->id,
            'prices' => [$cash->id => 50000],
        ]]);

        // A new price, and a blank where there was one.
        $this->save($school, $admin, [[
            'level_category_id' => $elementary,
            'fee_item_id' => $tuition->id,
            'prices' => [$cash->id => 2100000, $monthly->id => null],
        ]]);

        $this->assertSame([$cash->id => 2100000], $this->gradeList($school, $admin, 'Grade 5')["{$tuition->id}:"]);

        $this->save($school, $admin, [[
            'level_category_id' => $elementary,
            'fee_item_id' => $tuition->id,
            'remove' => true,
        ]]);

        $this->assertSame([], $this->gradeList($school, $admin, 'Grade 5'));
        // Grade 1's own extra stays.
        $this->assertSame(["{$books->id}:"], array_keys($this->gradeList($school, $admin, 'Grade 1')));
    }

    public function test_a_grade_level_added_to_an_education_level_takes_its_fees(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');

        $this->save($school, $admin, [[
            'level_category_id' => $this->group($school, 'Elementary'),
            'fee_item_id' => $tuition->id,
            'prices' => [$cash->id => 2000000],
        ]]);

        $categories = $this->actingAs($admin)->get($school->url('grade-levels'))->inertiaProps('categories');
        $picture = array_map(fn (array $group) => [
            'id' => $group['id'],
            'name' => $group['name'],
            'term_set_id' => $group['term_set_id'],
            'grade_levels' => [
                ...array_map(fn (array $level) => ['id' => $level['id'], 'name' => $level['name']], $group['grade_levels']),
                ...($group['name'] === 'Elementary' ? [['id' => null, 'name' => 'Grade 6 Special']] : []),
            ],
        ], $categories);

        $this->actingAs($admin)->post($school->url('grade-levels'), ['categories' => $picture])
            ->assertSessionHasNoErrors();

        $this->assertSame([$cash->id => 2000000], $this->gradeList($school, $admin, 'Grade 6 Special')["{$tuition->id}:"]);
    }

    public function test_copying_last_year_brings_the_education_level_fees_too(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $elementary = $this->group($school, 'Elementary');

        $this->save($school, $admin, [[
            'level_category_id' => $elementary,
            'fee_item_id' => $tuition->id,
            'prices' => [$cash->id => 2000000],
        ]]);

        $nextYear = SchoolYear::factory()->create([
            'school_id' => $school->id,
            'name' => '2027-2028',
            'starts_on' => '2027-06-01',
            'ends_on' => '2028-03-31',
        ]);

        $this->actingAs($admin)->post($school->url('fees/schedule/copy'), ['school_year_id' => $nextYear->id]);

        $levelSchedules = $this->actingAs($admin)
            ->get($school->url("fees/schedule?year={$nextYear->id}"))
            ->inertiaProps('levelSchedules');

        $this->assertSame([$cash->id => 2000000], $levelSchedules[$elementary]["{$tuition->id}:"]);
        $this->assertSame([$cash->id => 2000000], $this->gradeList($school, $admin, 'Grade 2', $nextYear)["{$tuition->id}:"]);
    }
}
