<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\SchoolStatus;
use App\Enums\SetupStep;
use App\Models\FeeItem;
use App\Models\GradeLevel;
use App\Models\PaymentPlan;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The schedule of fees: what each grade level pays for in one school
 * year, and how much.
 *
 * The school builds each grade level's list, so most of what is checked
 * here is about that list meaning exactly what it looks like: a thing not
 * on it is not charged at all, a blank price is not a zero, one grade
 * level's list is not another's, and one year's is not the next year's.
 */
class ScheduleOfFeesTest extends TestCase
{
    use RefreshDatabase, SetsUpSchools;

    /**
     * A school that has finished setup, and its admin.
     *
     * @return array{0: School, 1: User}
     */
    private function openSchool(): array
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);
        $this->actingAs($admin)->post($school->url('setup/finish'));

        return [$school->fresh(), $admin];
    }

    /**
     * Add a fee item through its own screen, and hand back the row.
     *
     * @param  list<array{name: string, price_centavos: int}>  $options
     */
    private function addItem(School $school, User $admin, string $name, array $options = [], ?int $basePriceCentavos = null): FeeItem
    {
        $this->actingAs($admin)->post($school->url('fees/items'), ['items' => [[
            'id' => null,
            'name' => $name,
            'fee_category_id' => null,
            // Required when there are no options, so one is always given then.
            'base_price_centavos' => $basePriceCentavos ?? ($options === [] ? 100000 : null),
            'options' => array_map(fn (array $option) => ['id' => null] + $option, $options),
        ]]]);

        return $this->within($school, fn () => $school->feeItems()->reorder('id', 'desc')->firstOrFail());
    }

    /**
     * Add a payment plan through its own screen, and hand back the row.
     *
     * @param  list<string>  $payments  What it splits into. One by default.
     */
    private function addPlan(School $school, User $admin, string $name, array $payments = ['Upon enrollment']): PaymentPlan
    {
        $this->actingAs($admin)->post($school->url('fees/plans'), ['plans' => [[
            'id' => null,
            'name' => $name,
            'payments' => array_map(fn (string $payment) => ['id' => null, 'name' => $payment], $payments),
        ]]]);

        return $this->within($school, fn () => $school->paymentPlans()->reorder('id', 'desc')->firstOrFail());
    }

    private function gradeLevel(School $school, string $name): int
    {
        return $this->within($school, fn () => $school->gradeLevels()->where('name', $name)->value('id'));
    }

    private function activeYear(School $school): SchoolYear
    {
        return $this->within($school, fn () => $school->activeSchoolYear()->firstOrFail());
    }

    /**
     * One row, in the shape the grid sends it: whose list it is on, what
     * it is, and what it costs on each plan.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function row(array $attributes): array
    {
        return [
            'fee_item_option_id' => null,
            'remove' => false,
            'prices' => [],
            ...$attributes,
        ];
    }

    /**
     * Save some rows, the way the screen does.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function save(School $school, User $user, SchoolYear|int $year, array $rows): TestResponse
    {
        return $this->actingAs($user)->post($school->url('fees/schedule'), [
            'school_year_id' => $year instanceof SchoolYear ? $year->id : $year,
            'rows' => array_map(fn (array $row) => $this->row($row), $rows),
        ]);
    }

    /**
     * What the screen would show for one grade level in the year on
     * screen: its list, and what each row is priced at.
     *
     * @return array<string, mixed>
     */
    private function listOnScreen(School $school, User $admin, int $gradeLevelId, ?SchoolYear $year = null): array
    {
        $url = $year === null ? 'fees/schedule' : "fees/schedule?year={$year->id}";
        $schedules = $this->actingAs($admin)->get($school->url($url))->inertiaProps('schedules');

        return data_get($schedules, (string) $gradeLevelId, []);
    }

    /** What the screen would show in one box. */
    private function priceOnScreen(
        School $school,
        User $admin,
        int $gradeLevelId,
        string $rowKey,
        int $planId,
        ?SchoolYear $year = null,
    ): ?int {
        return data_get($this->listOnScreen($school, $admin, $gradeLevelId, $year), "{$rowKey}.{$planId}");
    }

    private function nextYear(School $school): SchoolYear
    {
        return SchoolYear::factory()->create([
            'school_id' => $school->id,
            'name' => '2027-2028',
            'starts_on' => '2027-06-01',
            'ends_on' => '2028-03-31',
        ]);
    }

    // --------------------------------------- what a grade level pays for

    public function test_a_grade_level_starts_paying_for_nothing(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->addItem($school, $admin, 'Tuition');
        $this->addPlan($school, $admin, 'Cash');

        /*
         * The table is not every fee item with the ones that do not apply
         * left blank. Nursery has no PE Uniform row at all, because the school
         * puts on it only what that level actually pays for.
         */
        $this->actingAs($admin)
            ->get($school->url('fees/schedule'))
            ->assertInertia(fn ($page) => $page
                ->component('School/Fees/Schedule')
                ->where('schedules', [])
                ->count('addable', 1)
                ->etc());
    }

    public function test_everything_the_school_charges_for_is_offered_to_add(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->addItem($school, $admin, 'Tuition');
        $this->addItem($school, $admin, 'Books');

        $this->actingAs($admin)
            ->get($school->url('fees/schedule'))
            ->assertInertia(fn ($page) => $page
                ->where('addable.0.name', 'Books')
                ->where('addable.1.name', 'Tuition')
                ->count('addable', 2)
                ->etc());
    }

    public function test_adding_something_puts_it_on_that_levels_list_only(): void
    {
        [$school, $admin] = $this->openSchool();
        $pe = $this->addItem($school, $admin, 'PE Uniform');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');
        $kinder = $this->gradeLevel($school, 'Kinder');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1,
            'fee_item_id' => $pe->id,
            'prices' => [$cash->id => 45000],
        ]])->assertSessionHas('status', '1 item added, 1 price saved for 2026-2027.');

        $this->assertSame(
            ["{$pe->id}:" => [(string) $cash->id => 45000]],
            $this->listOnScreen($school, $admin, $grade1),
        );

        // Kinder was never given it, so Kinder does not pay for it.
        $this->assertSame([], $this->listOnScreen($school, $admin, $kinder));
    }

    public function test_something_added_survives_being_saved_before_it_is_priced(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        /*
         * What a grade level pays for is a list the school wrote, not
         * something implied by a price existing, so an item added before
         * anybody has typed a number is still there afterwards.
         */
        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1,
            'fee_item_id' => $tuition->id,
        ]])->assertSessionHas('status', '1 item added for 2026-2027.');

        $this->assertSame(["{$tuition->id}:" => []], $this->listOnScreen($school, $admin, $grade1));
    }

    public function test_taking_something_off_the_list_stops_it_being_charged(): void
    {
        [$school, $admin] = $this->openSchool();
        $pe = $this->addItem($school, $admin, 'PE Uniform');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1,
            'fee_item_id' => $pe->id,
            'prices' => [$cash->id => 45000],
        ]]);

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1,
            'fee_item_id' => $pe->id,
            'remove' => true,
        ]])->assertSessionHas('status', '1 removed for 2026-2027.');

        // The price goes with it: not charged at all, rather than charged
        // nothing.
        $this->assertSame([], $this->listOnScreen($school, $admin, $grade1));
        $this->assertSame(0, $this->within($school, fn () => $school->feeSchedulePrices()->count()));
    }

    public function test_adding_the_same_thing_twice_leaves_one_row(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [['grade_level_id' => $grade1, 'fee_item_id' => $tuition->id]]);
        $this->save($school, $admin, $year, [['grade_level_id' => $grade1, 'fee_item_id' => $tuition->id]])
            ->assertSessionHas('status', 'Nothing had changed.');

        $this->assertSame(1, $this->within($school, fn () => $school->feeScheduleItems()->count()));
    }

    public function test_a_fee_item_with_options_is_offered_a_row_per_option(): void
    {
        [$school, $admin] = $this->openSchool();
        $uniform = $this->addItem($school, $admin, 'Uniform', [
            ['name' => 'Small', 'price_centavos' => 50000],
            ['name' => 'Medium', 'price_centavos' => 70000],
        ]);

        $medium = $this->within($school, fn () => $uniform->options()->where('name', 'Medium')->firstOrFail());

        /*
         * An option already costs a particular amount before a grade level
         * is involved, and a student taking a Medium is charged the Medium
         * row, so each size is added and priced on its own, carrying what
         * the fee items screen gave it.
         */
        $this->actingAs($admin)
            ->get($school->url('fees/schedule'))
            ->assertInertia(fn ($page) => $page
                ->count('addable', 2)
                ->where('addable.0.optionName', 'Small')
                ->where('addable.1.optionName', 'Medium')
                ->where('addable.1.key', "{$uniform->id}:{$medium->id}")
                ->where('addable.1.suggestedCentavos', 70000)
                ->etc());
    }

    public function test_an_older_fee_item_saved_without_a_base_price_has_nothing_to_suggest(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');

        // Saved before a base price was required.
        $this->within($school, fn () => $tuition->update(['base_price_centavos' => null]));

        $this->actingAs($admin)
            ->get($school->url('fees/schedule'))
            ->assertInertia(fn ($page) => $page
                ->where('addable.0.optionName', null)
                ->where('addable.0.suggestedCentavos', null)
                ->etc());
    }

    public function test_a_fee_item_with_no_options_suggests_its_base_price(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->addItem($school, $admin, 'Tuition', basePriceCentavos: 2500000);

        $this->actingAs($admin)
            ->get($school->url('fees/schedule'))
            ->assertInertia(fn ($page) => $page
                ->where('addable.0.optionName', null)
                ->where('addable.0.suggestedCentavos', 2500000)
                ->etc());
    }

    public function test_an_options_own_price_wins_over_the_base_price(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->addItem($school, $admin, 'Uniform', [
            ['name' => 'Small', 'price_centavos' => 50000],
        ], 99900);

        $this->actingAs($admin)
            ->get($school->url('fees/schedule'))
            ->assertInertia(fn ($page) => $page
                ->where('addable.0.optionName', 'Small')
                ->where('addable.0.suggestedCentavos', 50000)
                ->etc());
    }

    public function test_a_hidden_fee_item_can_no_longer_be_added_anywhere(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [['grade_level_id' => $grade1, 'fee_item_id' => $tuition->id]]);

        // On a grade level's list, so removing it hides rather than deletes.
        $this->actingAs($admin)->post($school->url("fees/items/{$tuition->id}/remove"));

        $this->actingAs($admin)
            ->get($school->url('fees/schedule'))
            ->assertInertia(fn ($page) => $page->count('addable', 0)->etc());

        // The list already carrying it is untouched. That is what hiding
        // is for.
        $this->assertSame(1, $this->within($school, fn () => $school->feeScheduleItems()->count()));
    }

    public function test_each_plan_says_how_many_payments_it_splits_into(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->addPlan($school, $admin, 'Cash');
        $this->addPlan($school, $admin, 'Quarterly', ['Q1', 'Q2', 'Q3', 'Q4']);

        /*
         * So the table can say what one payment works out at. The dates
         * those payments fall on belong to the school year and are set on
         * their own screen; only the count matters here.
         */
        $this->actingAs($admin)
            ->get($school->url('fees/schedule'))
            ->assertInertia(fn ($page) => $page
                ->where('plans.0.name', 'Cash')
                ->where('plans.0.paymentCount', 1)
                ->where('plans.1.name', 'Quarterly')
                ->where('plans.1.paymentCount', 4)
                ->etc());
    }

    // ------------------------------------------------------------ pricing

    public function test_a_price_typed_and_saved_is_still_there_on_the_next_visit(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1,
            'fee_item_id' => $tuition->id,
            'prices' => [$cash->id => 1900050],
        ]])->assertRedirect();

        $this->assertSame(
            1900050,
            $this->priceOnScreen($school, $admin, $grade1, "{$tuition->id}:", $cash->id),
        );
    }

    public function test_the_same_thing_can_cost_a_different_amount_on_each_plan(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $monthly = $this->addPlan($school, $admin, 'Monthly');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        // Paying cash costing less than paying monthly is what schools
        // actually do, and nothing works one out from the other.
        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1,
            'fee_item_id' => $tuition->id,
            'prices' => [$cash->id => 1900000, $monthly->id => 2100000],
        ]])->assertRedirect();

        $this->assertSame(1900000, $this->priceOnScreen($school, $admin, $grade1, "{$tuition->id}:", $cash->id));
        $this->assertSame(2100000, $this->priceOnScreen($school, $admin, $grade1, "{$tuition->id}:", $monthly->id));
    }

    public function test_two_grade_levels_are_priced_entirely_separately(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');
        $grade6 = $this->gradeLevel($school, 'Grade 6');

        $this->save($school, $admin, $year, [
            ['grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000]],
            ['grade_level_id' => $grade6, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 2500000]],
        ])->assertRedirect();

        $this->assertSame(1900000, $this->priceOnScreen($school, $admin, $grade1, "{$tuition->id}:", $cash->id));
        $this->assertSame(2500000, $this->priceOnScreen($school, $admin, $grade6, "{$tuition->id}:", $cash->id));
    }

    public function test_each_grade_level_gets_one_price_list_per_year_however_often_it_is_saved(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        foreach ([1900000, 2000000, 2100000] as $price) {
            $this->save($school, $admin, $year, [[
                'grade_level_id' => $grade1,
                'fee_item_id' => $tuition->id,
                'prices' => [$cash->id => $price],
            ]]);
        }

        // One list, one row, one price. Saving again edits what is there
        // rather than laying a second price on top of the first.
        $this->assertSame(1, $this->within($school, fn () => $school->feeSchedules()->count()));
        $this->assertSame(1, $this->within($school, fn () => $school->feeScheduleItems()->count()));
        $this->assertSame(1, $this->within($school, fn () => $school->feeSchedulePrices()->count()));
        $this->assertSame(2100000, $this->priceOnScreen($school, $admin, $grade1, "{$tuition->id}:", $cash->id));
    }

    public function test_each_option_of_one_fee_item_is_priced_on_its_own(): void
    {
        [$school, $admin] = $this->openSchool();
        $uniform = $this->addItem($school, $admin, 'Uniform', [
            ['name' => 'Small', 'price_centavos' => 50000],
            ['name' => 'Large', 'price_centavos' => 100000],
        ]);
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $options = $this->within($school, fn () => $uniform->options()->get());
        $small = $options->firstWhere('name', 'Small');
        $large = $options->firstWhere('name', 'Large');

        $this->save($school, $admin, $year, [
            ['grade_level_id' => $grade1, 'fee_item_id' => $uniform->id, 'fee_item_option_id' => $small->id, 'prices' => [$cash->id => 55000]],
            ['grade_level_id' => $grade1, 'fee_item_id' => $uniform->id, 'fee_item_option_id' => $large->id, 'prices' => [$cash->id => 110000]],
        ])->assertRedirect();

        $this->assertSame(55000, $this->priceOnScreen($school, $admin, $grade1, "{$uniform->id}:{$small->id}", $cash->id));
        $this->assertSame(110000, $this->priceOnScreen($school, $admin, $grade1, "{$uniform->id}:{$large->id}", $cash->id));
    }

    // ------------------------------------- blank is not the same as zero

    public function test_a_price_cleared_is_taken_away_rather_than_turned_into_zero(): void
    {
        [$school, $admin] = $this->openSchool();
        $books = $this->addItem($school, $admin, 'Books');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $monthly = $this->addPlan($school, $admin, 'Monthly');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1,
            'fee_item_id' => $books->id,
            'prices' => [$cash->id => 300000, $monthly->id => 300000],
        ]]);

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1,
            'fee_item_id' => $books->id,
            'prices' => [$cash->id => null],
        ]])->assertSessionHas('status', '1 price cleared for 2026-2027.');

        /*
         * Nothing at all on cash, not a zero. Books is still on Grade 1's
         * list and still charged monthly. "We do not charge this here"
         * and "we charge nothing for this" are different sentences, and
         * only a missing price can say the first one.
         */
        $this->assertNull($this->priceOnScreen($school, $admin, $grade1, "{$books->id}:", $cash->id));
        $this->assertSame(300000, $this->priceOnScreen($school, $admin, $grade1, "{$books->id}:", $monthly->id));
        $this->assertSame(1, $this->within($school, fn () => $school->feeScheduleItems()->count()));
    }

    public function test_a_price_of_zero_is_kept_as_a_real_price(): void
    {
        [$school, $admin] = $this->openSchool();
        $books = $this->addItem($school, $admin, 'Books');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1,
            'fee_item_id' => $books->id,
            'prices' => [$cash->id => 0],
        ]])->assertRedirect();

        $this->assertSame(0, $this->priceOnScreen($school, $admin, $grade1, "{$books->id}:", $cash->id));
        $this->assertSame(1, $this->within($school, fn () => $school->feeSchedulePrices()->count()));
    }

    // -------------------------------------------------------- school years

    public function test_each_school_year_has_its_own_lists_and_prices(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $thisYear = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');
        $nextYear = $this->nextYear($school);

        $this->save($school, $admin, $thisYear, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000],
        ]]);
        $this->save($school, $admin, $nextYear, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 2100000],
        ]]);

        $this->assertSame(1900000, $this->priceOnScreen($school, $admin, $grade1, "{$tuition->id}:", $cash->id, $thisYear));
        $this->assertSame(2100000, $this->priceOnScreen($school, $admin, $grade1, "{$tuition->id}:", $cash->id, $nextYear));
    }

    public function test_last_years_lists_and_prices_can_be_copied_across_unchanged(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $lastYear = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $lastYear, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000],
        ]]);

        $nextYear = $this->nextYear($school);

        $this->actingAs($admin)
            ->post($school->url('fees/schedule/copy'), ['school_year_id' => $nextYear->id])
            ->assertSessionHas('status', '1 row was copied into 2027-2028. Check the prices before you rely on them.');

        // Exactly last year's figure. Nothing raises a price by itself.
        $this->assertSame(
            1900000,
            $this->priceOnScreen($school, $admin, $grade1, "{$tuition->id}:", $cash->id, $nextYear),
        );
    }

    /**
     * The rows one grade level takes in full at enrollment, as the screen
     * would be told.
     *
     * @return list<string>
     */
    private function upfrontOnScreen(School $school, User $admin, int $gradeLevelId, ?SchoolYear $year = null): array
    {
        $url = $year === null ? 'fees/schedule' : "fees/schedule?year={$year->id}";
        $upfront = $this->actingAs($admin)->get($school->url($url))->inertiaProps('upfront');

        return data_get($upfront, (string) $gradeLevelId, []);
    }

    public function test_paid_on_enrollment_is_decided_per_grade_level(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $year = $this->activeYear($school);
        $kinder = $this->gradeLevel($school, 'Kinder');
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        // Kinder pays tuition in full at enrollment; Grade 1 spreads it.
        $this->save($school, $admin, $year, [
            ['grade_level_id' => $kinder, 'fee_item_id' => $tuition->id, 'paid_upon_enrollment' => true],
            ['grade_level_id' => $grade1, 'fee_item_id' => $tuition->id],
        ])->assertSessionHas('status', '2 items added, 1 paid-on-enrollment setting changed for 2026-2027.');

        $this->assertSame(["{$tuition->id}:"], $this->upfrontOnScreen($school, $admin, $kinder));
        $this->assertSame([], $this->upfrontOnScreen($school, $admin, $grade1));
    }

    public function test_a_row_saved_only_for_its_price_keeps_its_mark(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $kinder = $this->gradeLevel($school, 'Kinder');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $kinder, 'fee_item_id' => $tuition->id, 'paid_upon_enrollment' => true,
        ]]);

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $kinder, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1500000],
        ]])->assertSessionHas('status', '1 price saved for 2026-2027.');

        $this->assertSame(["{$tuition->id}:"], $this->upfrontOnScreen($school, $admin, $kinder));
    }

    public function test_paid_on_enrollment_can_be_taken_off_again(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $year = $this->activeYear($school);
        $kinder = $this->gradeLevel($school, 'Kinder');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $kinder, 'fee_item_id' => $tuition->id, 'paid_upon_enrollment' => true,
        ]]);

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $kinder, 'fee_item_id' => $tuition->id, 'paid_upon_enrollment' => false,
        ]])->assertSessionHas('status', '1 paid-on-enrollment setting changed for 2026-2027.');

        $this->assertSame([], $this->upfrontOnScreen($school, $admin, $kinder));
    }

    public function test_copying_last_year_carries_paid_on_enrollment_across(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $lastYear = $this->activeYear($school);
        $kinder = $this->gradeLevel($school, 'Kinder');

        $this->save($school, $admin, $lastYear, [[
            'grade_level_id' => $kinder, 'fee_item_id' => $tuition->id, 'paid_upon_enrollment' => true,
        ]]);

        $nextYear = $this->nextYear($school);
        $this->actingAs($admin)->post($school->url('fees/schedule/copy'), ['school_year_id' => $nextYear->id]);

        $this->assertSame(["{$tuition->id}:"], $this->upfrontOnScreen($school, $admin, $kinder, $nextYear));
    }

    public function test_the_same_message_twice_in_a_row_is_still_two_messages(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $year = $this->activeYear($school);
        $kinder = $this->gradeLevel($school, 'Kinder');
        $this->save($school, $admin, $year, [['grade_level_id' => $kinder, 'fee_item_id' => $tuition->id]]);

        // Ticking and unticking say the very same words. The screen can only
        // tell them apart by the id, so each one needs a different id.
        $ids = [];

        foreach ([true, false] as $paidUpfront) {
            $this->save($school, $admin, $year, [[
                'grade_level_id' => $kinder, 'fee_item_id' => $tuition->id, 'paid_upon_enrollment' => $paidUpfront,
            ]]);

            $flash = $this->actingAs($admin)->get($school->url('fees/schedule'))->inertiaProps('flash');

            $this->assertSame('1 paid-on-enrollment setting changed for 2026-2027.', $flash['status']);
            $ids[] = $flash['id'];
        }

        $this->assertNotNull($ids[0]);
        $this->assertNotSame($ids[0], $ids[1]);
    }

    public function test_the_fee_items_screen_no_longer_carries_paid_on_enrollment(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->addItem($school, $admin, 'Tuition');

        $items = $this->actingAs($admin)->get($school->url('fees/items'))->inertiaProps('items');

        $this->assertArrayNotHasKey('paidUponEnrollment', $items[0]);
    }

    public function test_copying_last_year_replaces_what_this_year_already_had(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $books = $this->addItem($school, $admin, 'Books');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $lastYear = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');
        $kinder = $this->gradeLevel($school, 'Kinder');

        $this->save($school, $admin, $lastYear, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000],
        ]]);

        $nextYear = $this->nextYear($school);

        // Things this year has that last year did not: Books on Grade 1,
        // and a whole list for Kinder.
        $this->save($school, $admin, $nextYear, [
            ['grade_level_id' => $grade1, 'fee_item_id' => $books->id, 'prices' => [$cash->id => 300000]],
            ['grade_level_id' => $kinder, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1500000]],
        ]);

        $this->actingAs($admin)->post($school->url('fees/schedule/copy'), ['school_year_id' => $nextYear->id]);

        $this->assertSame(
            ["{$tuition->id}:" => [(string) $cash->id => 1900000]],
            $this->listOnScreen($school, $admin, $grade1, $nextYear),
        );
        $this->assertSame([], $this->listOnScreen($school, $admin, $kinder, $nextYear));

        // Last year is untouched by copying out of it.
        $this->assertSame(
            ["{$tuition->id}:" => [(string) $cash->id => 1900000]],
            $this->listOnScreen($school, $admin, $grade1, $lastYear),
        );
    }

    // ------------------------------------------------------ archived levels

    private function archive(School $school, int $gradeLevelId): void
    {
        $this->within($school, fn () => GradeLevel::query()->whereKey($gradeLevelId)->update(['archived_at' => now()]));
    }

    /**
     * The grade levels the screen lists, by name, with whether each is archived.
     *
     * @return array<string, bool>
     */
    private function levelsOnScreen(School $school, User $admin, ?SchoolYear $year = null): array
    {
        $url = $year === null ? 'fees/schedule' : "fees/schedule?year={$year->id}";
        $levels = $this->actingAs($admin)->get($school->url($url))->inertiaProps('gradeLevels');

        return collect($levels)->mapWithKeys(fn (array $level) => [$level['name'] => $level['archived']])->all();
    }

    public function test_an_archived_grade_level_is_not_offered_for_a_new_price_list(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->archive($school, $this->gradeLevel($school, 'Grade 1'));

        $levels = $this->levelsOnScreen($school, $admin);

        $this->assertArrayNotHasKey('Grade 1', $levels);
        $this->assertArrayHasKey('Grade 2', $levels);
        $this->assertFalse($levels['Grade 2']);
    }

    public function test_the_screen_loads_each_levels_group_in_one_query_rather_than_one_per_level(): void
    {
        [$school, $admin] = $this->openSchool();

        DB::enableQueryLog();
        $this->actingAs($admin)->get($school->url('fees/schedule'))->assertOk();
        $groupLookups = collect(DB::getQueryLog())
            ->filter(fn (array $query) => str_starts_with($query['query'], 'select * from "level_categories"'))
            ->count();
        DB::disableQueryLog();

        // The school has thirteen grade levels; a lookup each would be thirteen.
        // Two: one for the grade levels' groups, one for the education level lists.
        $this->assertLessThanOrEqual(2, $groupLookups);
    }

    public function test_an_archived_grade_level_keeps_its_price_list_read_only(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000],
        ]]);
        $this->archive($school, $grade1);

        // Still listed in the year it has a list in, flagged, with its prices.
        $this->assertTrue($this->levelsOnScreen($school, $admin, $year)['Grade 1']);
        $this->assertSame(1900000, $this->priceOnScreen($school, $admin, $grade1, "{$tuition->id}:", $cash->id, $year));

        // A year it has no list in does not list it at all.
        $this->assertArrayNotHasKey('Grade 1', $this->levelsOnScreen($school, $admin, $this->nextYear($school)));
    }

    public function test_a_price_aimed_at_an_archived_grade_level_writes_nothing(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000],
        ]]);
        $this->archive($school, $grade1);

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 2500000],
        ]])->assertSessionHas('status', 'Nothing had changed.');

        $this->assertSame(1900000, $this->priceOnScreen($school, $admin, $grade1, "{$tuition->id}:", $cash->id, $year));

        // Nor can a level without a list be given one.
        $grade2 = $this->gradeLevel($school, 'Grade 2');
        $this->archive($school, $grade2);
        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade2, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1000000],
        ]]);

        $this->assertSame([], $this->listOnScreen($school, $admin, $grade2, $year));
    }

    public function test_copying_last_year_skips_archived_levels_and_keeps_their_lists_this_year(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $lastYear = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');
        $grade2 = $this->gradeLevel($school, 'Grade 2');

        foreach ([$grade1, $grade2] as $level) {
            $this->save($school, $admin, $lastYear, [[
                'grade_level_id' => $level, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000],
            ]]);
        }

        $nextYear = $this->nextYear($school);

        // Grade 1 already has a list in the new year, then is archived.
        $this->save($school, $admin, $nextYear, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 2100000],
        ]]);
        $this->archive($school, $grade1);

        $this->actingAs($admin)
            ->post($school->url('fees/schedule/copy'), ['school_year_id' => $nextYear->id])
            ->assertSessionHas('status', '1 row was copied into 2027-2028. Check the prices before you rely on them.');

        // Grade 2 came across; Grade 1 neither received last year's list
        // nor lost the one it had.
        $this->assertSame(1900000, $this->priceOnScreen($school, $admin, $grade2, "{$tuition->id}:", $cash->id, $nextYear));
        $this->assertSame(2100000, $this->priceOnScreen($school, $admin, $grade1, "{$tuition->id}:", $cash->id, $nextYear));
        $this->assertSame(1900000, $this->priceOnScreen($school, $admin, $grade1, "{$tuition->id}:", $cash->id, $lastYear));
    }

    public function test_the_copy_is_not_offered_when_last_years_only_list_belongs_to_an_archived_level(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $grade1 = $this->gradeLevel($school, 'Grade 1');
        $nextYear = $this->nextYear($school);

        $this->save($school, $admin, $this->activeYear($school), [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000],
        ]]);

        // While the level is in use, its list is something to copy.
        $this->actingAs($admin)
            ->get($school->url("fees/schedule?year={$nextYear->id}"))
            ->assertInertia(fn ($page) => $page->where('copyFrom.name', '2026-2027')->etc());

        $this->archive($school, $grade1);

        $this->actingAs($admin)
            ->get($school->url("fees/schedule?year={$nextYear->id}"))
            ->assertInertia(fn ($page) => $page->where('copyFrom', null)->etc());
    }

    public function test_a_school_in_its_first_year_is_never_offered_the_copy(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->addItem($school, $admin, 'Tuition');
        $this->addPlan($school, $admin, 'Cash');

        $this->actingAs($admin)
            ->get($school->url('fees/schedule'))
            ->assertInertia(fn ($page) => $page->where('copyFrom', null)->etc());
    }

    // ------------------------------------------------------ what is refused

    public function test_a_negative_price_is_refused(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => -100],
        ]])->assertSessionHasErrors("rows.0.prices.{$cash->id}");

        $this->assertSame(0, $this->within($school, fn () => $school->feeScheduleItems()->count()));
    }

    public function test_something_that_is_not_a_number_is_refused(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 'nineteen thousand'],
        ]])->assertSessionHasErrors("rows.0.prices.{$cash->id}");
    }

    public function test_one_refused_price_writes_none_of_it(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $books = $this->addItem($school, $admin, 'Books');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [
            ['grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000]],
            ['grade_level_id' => $grade1, 'fee_item_id' => $books->id, 'prices' => [$cash->id => -1]],
        ])->assertSessionHasErrors();

        $this->assertSame(0, $this->within($school, fn () => $school->feeScheduleItems()->count()));
    }

    // --------------------------------------------------------------- access

    public function test_a_staff_member_without_the_permission_cannot_open_the_screen(): void
    {
        [$school] = $this->openSchool();
        $cashier = $this->staffWith($school, 'Cashier');

        // A member of the school who cannot open a page is sent to the
        // dashboard with a word about it, not shown an error.
        $this->actingAs($cashier)
            ->get($school->url('fees/schedule'))
            ->assertRedirect($school->url());

        $this->assertFalse($cashier->can(Permission::ManageFeeSetup->value));
    }

    public function test_a_staff_member_without_the_permission_cannot_save_at_the_server(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $cashier = $this->staffWith($school, 'Cashier');

        $this->save($school, $cashier, $year, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000],
        ]])->assertForbidden();

        $this->actingAs($cashier)
            ->post($school->url('fees/schedule/copy'), ['school_year_id' => $year->id])
            ->assertForbidden();

        $this->assertSame(0, $this->within($school, fn () => $school->feeScheduleItems()->count()));
    }

    // ------------------------------------------------- one school's own

    public function test_lists_written_at_one_school_never_show_at_another(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000],
        ]]);

        $other = $this->school(['subdomain' => 'bnhs', 'status' => SchoolStatus::Active]);
        $theirAdmin = $this->admin($other);

        $this->actingAs($theirAdmin)
            ->get($other->url('fees/schedule'))
            ->assertInertia(fn ($page) => $page->where('schedules', [])->count('addable', 0)->etc());
    }

    public function test_a_row_aimed_at_another_schools_grade_level_writes_nothing(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);

        $other = $this->school(['subdomain' => 'bnhs', 'status' => SchoolStatus::Active]);
        $theirGrade = $this->within(
            $other,
            fn () => GradeLevel::factory()->create(['school_id' => $other->id])->id,
        );

        /*
         * Passed over rather than refused. The screen cannot produce this,
         * so it is somebody sending it by hand, and the answer that
         * matters is that nothing is written into the other school's year.
         */
        $this->save($school, $admin, $year, [[
            'grade_level_id' => $theirGrade, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000],
        ]])->assertRedirect();

        $this->assertDatabaseCount('fee_schedule_items', 0);
        $this->assertDatabaseCount('fee_schedules', 0);
    }

    public function test_a_year_belonging_to_another_school_is_not_found(): void
    {
        [$school, $admin] = $this->openSchool();

        $other = $this->school(['subdomain' => 'bnhs', 'status' => SchoolStatus::Active]);
        $theirYear = SchoolYear::factory()->create(['school_id' => $other->id]);

        $this->save($school, $admin, $theirYear->id, [])->assertNotFound();
    }

    // --------------------------- what a grade level's list holds onto

    public function test_a_fee_item_a_grade_level_pays_for_is_hidden_rather_than_deleted(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000],
        ]]);

        // The warning says what it is about to disturb, counted in price
        // lists rather than in prices.
        $this->actingAs($admin)
            ->get($school->url('fees/items'))
            ->assertInertia(fn ($page) => $page
                ->where('items.0.dependants', [['label' => 'grade level price list', 'count' => 1]])
                ->etc());

        $this->actingAs($admin)
            ->post($school->url("fees/items/{$tuition->id}/remove"))
            ->assertSessionHas('status', 'Tuition has been removed from your fee items. What already uses it is unchanged.');

        $this->assertDatabaseHas('fee_items', ['id' => $tuition->id]);
        $this->assertNotNull($this->within($school, fn () => $school->feeItems()->find($tuition->id)->hidden_at));
        $this->assertSame(1, $this->within($school, fn () => $school->feeScheduleItems()->count()));
    }

    public function test_a_payment_plan_something_is_priced_on_is_hidden_rather_than_deleted(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');
        $cash = $this->addPlan($school, $admin, 'Cash');
        $year = $this->activeYear($school);
        $grade1 = $this->gradeLevel($school, 'Grade 1');

        $this->save($school, $admin, $year, [[
            'grade_level_id' => $grade1, 'fee_item_id' => $tuition->id, 'prices' => [$cash->id => 1900000],
        ]]);

        $this->actingAs($admin)->post($school->url("fees/plans/{$cash->id}/remove"));

        $this->assertNotNull($this->within($school, fn () => $school->paymentPlans()->find($cash->id)->hidden_at));
        $this->assertSame(1, $this->within($school, fn () => $school->feeSchedulePrices()->count()));
    }

    public function test_a_fee_item_no_grade_level_pays_for_is_still_deleted_for_good(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, 'Tuition');

        $this->actingAs($admin)
            ->post($school->url("fees/items/{$tuition->id}/remove"))
            ->assertSessionHas('status', 'Tuition has been removed.');

        $this->assertDatabaseMissing('fee_items', ['id' => $tuition->id]);
    }
}
