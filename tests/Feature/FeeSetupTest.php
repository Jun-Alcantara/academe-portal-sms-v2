<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\SchoolStatus;
use App\Enums\SetupStep;
use App\Fees\FeeSetupDependants;
use App\Models\FeeItem;
use App\Models\PaymentPlan;
use App\Models\PlanPayment;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Fee setup: what a school charges for, and the ways those charges can be
 * paid.
 *
 * The two lists everything else about fees is built on, so most of what is
 * checked here is about them holding still: order surviving a reload, a
 * payment keeping its identity through a rename, and nothing disappearing
 * out from under whatever relies on it.
 */
class FeeSetupTest extends TestCase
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
     * One fee item, in the shape the screen sends it.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function item(array $attributes = []): array
    {
        return [
            'id' => null,
            'name' => 'Tuition',
            'fee_category_id' => null,
            'base_price_centavos' => 100000,
            'options' => [],
            ...$attributes,
        ];
    }

    /**
     * What the Save button sends: the changed items, and only those.
     *
     * @param  list<array<string, mixed>>  $items
     * @return array<string, mixed>
     */
    private function itemsPayload(array $items): array
    {
        return ['items' => array_map(fn (array $item) => $this->item($item), $items)];
    }

    /**
     * Add a fee item through the screen, and hand back the row it made.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function addItem(School $school, User $admin, array $attributes = []): FeeItem
    {
        $this->actingAs($admin)->post($school->url('fees/items'), $this->itemsPayload([$attributes]));

        // reorder(), not orderBy(): the relation already sorts by position,
        // and a second clause after it never decides anything.
        return $this->within($school, fn () => $school->feeItems()->reorder('id', 'desc')->firstOrFail());
    }

    /**
     * The shape the payment plans screen sends back.
     *
     * @param  list<array{id?: int|null, name: string, payments: list<array{id?: int|null, name: string}>}>  $plans
     * @return array<string, mixed>
     */
    private function plansPayload(array $plans): array
    {
        return ['plans' => array_map(fn (array $plan) => [
            'id' => $plan['id'] ?? null,
            'name' => $plan['name'],
            'payments' => array_map(fn (array $payment) => [
                'id' => $payment['id'] ?? null,
                'name' => $payment['name'],
            ], $plan['payments']),
        ], $plans)];
    }

    /**
     * Pretend something in the school relies on every fee item and plan,
     * which is the state this codebase cannot reach on its own yet: there
     * is no schedule of fees and no students table for anything to point
     * from. Swapping the counter is what lets the hiding rule be tested
     * now rather than when the next ticket lands.
     */
    private function pretendSomethingReliesOnEverything(): void
    {
        $this->app->instance(FeeSetupDependants::class, new class extends FeeSetupDependants
        {
            public function forFeeItem(FeeItem $item): array
            {
                return ['grade level price lists' => 2];
            }

            public function forPaymentPlan(PaymentPlan $plan): array
            {
                return ['students' => 7];
            }
        });
    }

    // ---------------------------------------------------------------- items

    public function test_fee_items_read_a_to_z_whatever_order_they_were_added_in(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)
            ->post($school->url('fees/items'), $this->itemsPayload([['name' => 'Uniform']]))
            ->assertRedirect();

        $this->addItem($school, $admin, ['name' => 'Books']);
        $this->addItem($school, $admin, ['name' => 'Tuition']);

        // Nothing is arranged by hand: a list of hundreds has no order
        // anyone could hold, so it is simply alphabetical.
        $this->assertSame(
            ['Books', 'Tuition', 'Uniform'],
            $this->within($school, fn () => $school->feeItems()->pluck('name')->all()),
        );
    }

    public function test_saving_one_fee_item_leaves_every_other_one_alone(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, ['name' => 'Tuition']);
        $books = $this->addItem($school, $admin, ['name' => 'Books']);

        $this->actingAs($admin)->post(
            $school->url('fees/items'),
            $this->itemsPayload([['id' => $tuition->id, ...['name' => 'Tuition and misc']]]),
        )->assertRedirect();

        $after = $this->within($school, fn () => $school->feeItems()->get());

        // Renaming must not make a new row: a price list points at the id.
        $this->assertSame(['Books', 'Tuition and misc'], $after->pluck('name')->all());
        $this->assertSame('Tuition and misc', $after->firstWhere('id', $tuition->id)->name);
        $this->assertSame('Books', $after->firstWhere('id', $books->id)->name);
    }

    public function test_one_save_writes_the_new_and_the_changed_together(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, ['name' => 'Tuition']);
        $books = $this->addItem($school, $admin, ['name' => 'Books']);

        $this->actingAs($admin)->post($school->url('fees/items'), $this->itemsPayload([
            ['id' => $tuition->id, 'name' => 'Tuition and misc'],
            ['id' => $books->id, 'name' => 'Books and modules'],
            ['name' => 'Uniform'],
        ]))->assertRedirect()->assertSessionHas('status', '1 fee item added, 2 saved.');

        $this->assertSame(
            ['Books and modules', 'Tuition and misc', 'Uniform'],
            $this->within($school, fn () => $school->feeItems()->pluck('name')->all()),
        );
    }

    public function test_a_refused_save_writes_none_of_it(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->addItem($school, $admin, ['name' => 'Tuition']);

        // The second item has no name, so neither is written. A half-saved
        // screen is worse than a refused one.
        $this->actingAs($admin)->post($school->url('fees/items'), $this->itemsPayload([
            ['id' => $tuition->id, 'name' => 'Tuition and misc'],
            ['name' => ''],
        ]))->assertSessionHasErrors('items.1.name');

        $this->assertSame(
            ['Tuition'],
            $this->within($school, fn () => $school->feeItems()->pluck('name')->all()),
        );
    }

    public function test_a_base_price_is_saved_and_shown(): void
    {
        [$school, $admin] = $this->openSchool();

        $item = $this->addItem($school, $admin, ['name' => 'Tuition', 'base_price_centavos' => 2500050]);

        $this->assertSame(2500050, $item->base_price_centavos);

        $this->actingAs($admin)
            ->get($school->url('fees/items'))
            ->assertInertia(fn ($page) => $page
                ->where('items.0.basePriceCentavos', 2500050)
                ->etc());
    }

    public function test_a_fee_item_with_no_options_needs_a_base_price(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)
            ->post($school->url('fees/items'), $this->itemsPayload([
                ['name' => 'Tuition', 'base_price_centavos' => null],
            ]))
            ->assertSessionHasErrors(['items.0.base_price_centavos' => 'Give it a base price.']);

        $this->assertSame(0, $this->within($school, fn () => $school->feeItems()->count()));
    }

    public function test_a_fee_item_with_options_may_leave_the_base_price_blank(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)
            ->post($school->url('fees/items'), $this->itemsPayload([
                [
                    'name' => 'Uniform',
                    'base_price_centavos' => null,
                    'options' => [['id' => null, 'name' => 'Small', 'price_centavos' => 50000]],
                ],
            ]))
            ->assertSessionHasNoErrors();
    }

    public function test_a_base_price_cannot_be_negative(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)
            ->post($school->url('fees/items'), $this->itemsPayload([
                ['name' => 'Tuition', 'base_price_centavos' => -1],
            ]))
            ->assertSessionHasErrors('items.0.base_price_centavos');
    }

    public function test_an_options_price_comes_back_to_the_centavo(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->addItem($school, $admin, ['name' => 'Uniform', 'options' => [
            ['id' => null, 'name' => 'Small', 'price_centavos' => 50000],
            ['id' => null, 'name' => 'Medium', 'price_centavos' => 55050],
            ['id' => null, 'name' => 'Large', 'price_centavos' => 60099],
        ]]);

        $prices = $this->within(
            $school,
            fn () => $school->feeItemOptions()->orderBy('position')->pluck('price_centavos', 'name')->all(),
        );

        $this->assertSame(['Small' => 50000, 'Medium' => 55050, 'Large' => 60099], $prices);
    }

    public function test_an_option_dropped_from_the_screen_is_removed(): void
    {
        [$school, $admin] = $this->openSchool();
        $item = $this->addItem($school, $admin, ['name' => 'Uniform', 'options' => [
            ['id' => null, 'name' => 'Small', 'price_centavos' => 50000],
            ['id' => null, 'name' => 'Large', 'price_centavos' => 60000],
        ]]);

        $this->actingAs($admin)->post(
            $school->url('fees/items'),
            $this->itemsPayload([['id' => $item->id, ...[
                'name' => 'Uniform',
                'options' => [['id' => null, 'name' => 'Small', 'price_centavos' => 50000]],
            ]]]),
        );

        $this->assertSame(
            ['Small'],
            $this->within($school, fn () => $school->feeItemOptions()->pluck('name')->all()),
        );
    }

    public function test_a_fee_item_cannot_be_saved_without_a_name(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)
            ->post($school->url('fees/items'), $this->itemsPayload([['name' => '  ']]))
            ->assertSessionHasErrors('items.0.name');
    }

    public function test_two_fee_items_at_one_school_cannot_share_a_name(): void
    {
        [$school, $admin] = $this->openSchool();
        $books = $this->addItem($school, $admin, ['name' => 'Books']);

        $this->actingAs($admin)
            ->post($school->url('fees/items'), $this->itemsPayload([['name' => 'books']]))
            ->assertSessionHasErrors('items.0.name');

        // Saving an item under its own name is not a clash with itself.
        $this->actingAs($admin)
            ->post(
                $school->url('fees/items'),
                $this->itemsPayload([['id' => $books->id, ...['name' => 'Books']]]),
            )
            ->assertSessionHasNoErrors();
    }

    // --------------------------------------------------------------- groups

    public function test_a_fee_item_can_be_put_in_a_group(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)->post($school->url('fees/categories'), [
            'categories' => [
                ['id' => null, 'name' => 'Tuition'],
                ['id' => null, 'name' => 'Miscellaneous'],
            ],
        ])->assertRedirect();

        $misc = $this->within($school, fn () => $school->feeCategories()->where('name', 'Miscellaneous')->firstOrFail());
        $item = $this->addItem($school, $admin, ['name' => 'Library', 'fee_category_id' => $misc->id]);

        $this->assertSame($misc->id, $item->fee_category_id);
        $this->assertSame(
            ['Tuition', 'Miscellaneous'],
            $this->within($school, fn () => $school->feeCategories()->pluck('name')->all()),
        );
    }

    public function test_an_item_moved_to_another_group_reads_in_place_there(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)->post($school->url('fees/categories'), [
            'categories' => [['id' => null, 'name' => 'Tuition'], ['id' => null, 'name' => 'Other']],
        ]);

        [$tuition, $other] = $this->within(
            $school,
            fn () => $school->feeCategories()->orderBy('position')->get()->all(),
        );

        $this->addItem($school, $admin, ['name' => 'ID card', 'fee_category_id' => $other->id]);
        $this->addItem($school, $admin, ['name' => 'Books', 'fee_category_id' => $other->id]);
        $moved = $this->addItem($school, $admin, ['name' => 'Tuition fee', 'fee_category_id' => $tuition->id]);

        $this->actingAs($admin)->post(
            $school->url('fees/items'),
            $this->itemsPayload([['id' => $moved->id, ...[
                'name' => 'Tuition fee',
                'fee_category_id' => $other->id,
            ]]]),
        );

        // A to Z in its new group, not stuck on the end of it.
        $this->assertSame(
            ['Books', 'ID card', 'Tuition fee'],
            $this->within($school, fn () => $school->feeItems()
                ->where('fee_category_id', $other->id)->pluck('name')->all()),
        );
    }

    public function test_removing_a_group_ungroups_its_items_rather_than_losing_them(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)->post($school->url('fees/categories'), [
            'categories' => [['id' => null, 'name' => 'Miscellaneous']],
        ]);

        $misc = $this->within($school, fn () => $school->feeCategories()->firstOrFail());
        $this->addItem($school, $admin, ['name' => 'Library', 'fee_category_id' => $misc->id]);
        $this->addItem($school, $admin, ['name' => 'Laboratory', 'fee_category_id' => $misc->id]);

        $this->actingAs($admin)->post($school->url('fees/categories'), ['categories' => []])
            ->assertRedirect();

        $items = $this->within($school, fn () => $school->feeItems()->get());

        $this->assertSame(0, $this->within($school, fn () => $school->feeCategories()->count()));
        $this->assertCount(2, $items);
        $this->assertTrue($items->every(fn (FeeItem $item) => $item->fee_category_id === null));
    }

    public function test_the_screen_is_told_how_many_items_each_group_holds(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)->post($school->url('fees/categories'), [
            'categories' => [['id' => null, 'name' => 'Miscellaneous']],
        ]);

        $misc = $this->within($school, fn () => $school->feeCategories()->firstOrFail());
        $this->addItem($school, $admin, ['name' => 'Library', 'fee_category_id' => $misc->id]);
        $this->addItem($school, $admin, ['name' => 'Laboratory', 'fee_category_id' => $misc->id]);

        $this->actingAs($admin)
            ->get($school->url('fees/items'))
            ->assertInertia(fn ($page) => $page
                ->where('categories.0.name', 'Miscellaneous')
                ->where('categories.0.itemCount', 2));
    }

    public function test_two_groups_at_one_school_cannot_share_a_name(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)->post($school->url('fees/categories'), [
            'categories' => [['id' => null, 'name' => 'Other'], ['id' => null, 'name' => 'other']],
        ])->assertSessionHasErrors('categories.1.name');
    }

    public function test_a_group_from_another_school_leaves_the_item_ungrouped(): void
    {
        [$first, $firstAdmin] = $this->openSchool();
        $this->actingAs($firstAdmin)->post($first->url('fees/categories'), [
            'categories' => [['id' => null, 'name' => 'Theirs']],
        ]);
        $theirs = $this->within($first, fn () => $first->feeCategories()->firstOrFail());

        $second = $this->school(['subdomain' => 'bnhs', 'status' => SchoolStatus::Active]);
        $secondAdmin = $this->admin($second);

        $this->actingAs($secondAdmin)->post($second->url('fees/items'), $this->itemsPayload([
            ['name' => 'Books', 'fee_category_id' => $theirs->id],
        ]))->assertRedirect();

        $this->assertNull($this->within($second, fn () => $second->feeItems()->firstOrFail())->fee_category_id);
    }

    // -------------------------------------------------------------- removal

    public function test_removing_a_fee_item_nothing_relies_on_removes_it_for_good(): void
    {
        [$school, $admin] = $this->openSchool();
        $item = $this->addItem($school, $admin, ['name' => 'Books']);

        $this->actingAs($admin)->post($school->url("fees/items/{$item->id}/remove"))->assertRedirect();

        $this->assertSame(0, $this->within($school, fn () => $school->feeItems()->count()));
    }

    public function test_removing_a_fee_item_something_relies_on_hides_it_instead(): void
    {
        [$school, $admin] = $this->openSchool();
        $item = $this->addItem($school, $admin, ['name' => 'Books']);

        $this->pretendSomethingReliesOnEverything();
        $this->actingAs($admin)->post($school->url("fees/items/{$item->id}/remove"))->assertRedirect();

        $after = $this->within($school, fn () => $school->feeItems()->findOrFail($item->id));

        // Still there for whatever points at it, gone from the list the
        // school chooses from.
        $this->assertNotNull($after->hidden_at);
        $this->assertSame(0, $this->within($school, fn () => $school->feeItems()->inUse()->count()));
    }

    public function test_a_hidden_fee_item_is_not_offered_and_does_not_hold_its_name(): void
    {
        [$school, $admin] = $this->openSchool();
        $item = $this->addItem($school, $admin, ['name' => 'Books']);

        $this->pretendSomethingReliesOnEverything();
        $this->actingAs($admin)->post($school->url("fees/items/{$item->id}/remove"));

        $this->actingAs($admin)
            ->get($school->url('fees/items'))
            ->assertInertia(fn ($page) => $page->component('School/Fees/Items')->has('items', 0));

        // The hidden one must not keep the name from being used again.
        $this->actingAs($admin)
            ->post($school->url('fees/items'), $this->itemsPayload([['name' => 'Books']]))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $this->within($school, fn () => $school->feeItems()->inUse()->count()));
    }

    public function test_a_hidden_fee_item_is_left_out_of_its_groups_count(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->actingAs($admin)->post($school->url('fees/categories'), [
            'categories' => [['id' => null, 'name' => 'Miscellaneous']],
        ]);

        $misc = $this->within($school, fn () => $school->feeCategories()->firstOrFail());
        $this->addItem($school, $admin, ['name' => 'Library', 'fee_category_id' => $misc->id]);
        $gone = $this->addItem($school, $admin, ['name' => 'Laboratory', 'fee_category_id' => $misc->id]);

        $this->pretendSomethingReliesOnEverything();
        $this->actingAs($admin)->post($school->url("fees/items/{$gone->id}/remove"));

        $this->actingAs($admin)
            ->get($school->url('fees/items'))
            ->assertInertia(fn ($page) => $page->where('categories.0.itemCount', 1));
    }

    // ---------------------------------------------------------------- plans

    public function test_a_school_with_no_plans_finds_cash_already_made(): void
    {
        [$school, $admin] = $this->openSchool();
        $year = $this->within($school, fn () => $school->schoolYears()->firstOrFail());

        $this->actingAs($admin)->get($school->url('fees/plans'))
            ->assertInertia(fn ($page) => $page
                ->component('School/Fees/Plans')
                ->count('plans', 1)
                ->where('plans.0.name', 'Cash')
                ->count('plans.0.payments', 1)
                ->where('plans.0.payments.0.name', 'Upon enrollment')
                ->where('plans.0.payments.0.dueOn', $year->starts_on->toDateString())
                // The ready-made Monthly and Quarterly plans are dated from both ends of the year.
                ->where('schoolYear.startsOn', $year->starts_on->toDateString())
                ->where('schoolYear.endsOn', $year->ends_on->toDateString())
                ->etc());
    }

    public function test_cash_is_not_made_again_once_removed(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->actingAs($admin)->get($school->url('fees/plans'));
        $cash = $this->within($school, fn () => $school->paymentPlans()->firstOrFail());

        $this->actingAs($admin)->post($school->url("fees/plans/{$cash->id}/remove"));

        $this->actingAs($admin)->get($school->url('fees/plans'))
            ->assertInertia(fn ($page) => $page->count('plans', 0)->etc());
    }

    public function test_a_school_with_plans_of_its_own_is_not_given_cash(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->actingAs($admin)->post($school->url('fees/plans'), $this->plansPayload([
            ['name' => 'Monthly', 'payments' => [['name' => 'June']]],
        ]));

        $this->actingAs($admin)->get($school->url('fees/plans'))
            ->assertInertia(fn ($page) => $page
                ->count('plans', 1)
                ->where('plans.0.name', 'Monthly')
                ->etc());
    }

    public function test_a_payment_plan_keeps_its_payments_in_order(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)->post($school->url('fees/plans'), $this->plansPayload([
            ['name' => 'Quarterly', 'payments' => [
                ['name' => 'Upon enrollment'],
                ['name' => 'Q1'],
                ['name' => 'Q2'],
            ]],
        ]))->assertRedirect();

        $plan = $this->within($school, fn () => $school->paymentPlans()->with('payments')->firstOrFail());

        $this->assertSame('Quarterly', $plan->name);
        $this->assertSame(['Upon enrollment', 'Q1', 'Q2'], $plan->payments->pluck('name')->all());
    }

    public function test_a_plan_needs_at_least_one_payment(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)
            ->post($school->url('fees/plans'), $this->plansPayload([['name' => 'Cash', 'payments' => []]]))
            ->assertSessionHasErrors('plans.0.payments');
    }

    public function test_a_payment_left_blank_is_refused_against_that_payment(): void
    {
        [$school, $admin] = $this->openSchool();

        /*
         * Keyed to the payment, not to the plan. The screen shows the
         * complaint under the box it is about, and a message filed against
         * the plan would appear nowhere at all.
         */
        $this->actingAs($admin)
            ->post($school->url('fees/plans'), $this->plansPayload([
                ['name' => 'Quarterly', 'payments' => [['name' => 'Q1'], ['name' => '   ']]],
            ]))
            ->assertSessionHasErrors('plans.0.payments.1.name');

        $this->assertSame(0, $this->within($school, fn () => $school->paymentPlans()->count()));
    }

    public function test_one_plan_cannot_have_the_same_payment_twice(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)
            ->post($school->url('fees/plans'), $this->plansPayload([
                ['name' => 'Quarterly', 'payments' => [['name' => 'Q1'], ['name' => 'q1']]],
            ]))
            ->assertSessionHasErrors('plans.0.payments.1.name');
    }

    public function test_payment_plans_read_a_to_z_whatever_order_they_were_added_in(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)->post($school->url('fees/plans'), $this->plansPayload([
            ['name' => 'Quarterly', 'payments' => [['name' => 'Q1']]],
        ]));
        $this->actingAs($admin)->post($school->url('fees/plans'), $this->plansPayload([
            ['name' => 'Cash', 'payments' => [['name' => 'In full']]],
        ]));

        $this->assertSame(
            ['Cash', 'Quarterly'],
            $this->within($school, fn () => $school->paymentPlans()->pluck('name')->all()),
        );
    }

    public function test_one_save_writes_the_new_and_the_changed_plans_together(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)->post($school->url('fees/plans'), $this->plansPayload([
            ['name' => 'Quarterly', 'payments' => [['name' => 'Q1']]],
        ]));

        $quarterly = $this->within($school, fn () => $school->paymentPlans()->with('payments')->firstOrFail());

        $this->actingAs($admin)->post($school->url('fees/plans'), $this->plansPayload([
            [
                'id' => $quarterly->id,
                'name' => 'Quarterly plan',
                'payments' => [['id' => $quarterly->payments[0]->id, 'name' => 'Q1']],
            ],
            ['name' => 'Cash', 'payments' => [['name' => 'In full']]],
        ]))->assertSessionHas('status', '1 payment plan added, 1 saved.');

        $this->assertSame(
            ['Cash', 'Quarterly plan'],
            $this->within($school, fn () => $school->paymentPlans()->pluck('name')->all()),
        );
    }

    public function test_saving_one_plan_leaves_another_plans_payments_alone(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)->post($school->url('fees/plans'), $this->plansPayload([
            ['name' => 'Quarterly', 'payments' => [['name' => 'Q1'], ['name' => 'Q2']]],
            ['name' => 'Cash', 'payments' => [['name' => 'In full']]],
        ]));

        $cash = $this->within($school, fn () => $school->paymentPlans()->where('name', 'Cash')->with('payments')->firstOrFail());

        // A save that mentions only Cash must not strip Quarterly's.
        $this->actingAs($admin)->post($school->url('fees/plans'), $this->plansPayload([
            [
                'id' => $cash->id,
                'name' => 'Cash in full',
                'payments' => [['id' => $cash->payments[0]->id, 'name' => 'In full']],
            ],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(
            3,
            $this->within($school, fn () => $school->planPayments()->count()),
        );
    }

    public function test_the_first_payment_is_not_special_and_can_be_removed(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)->post($school->url('fees/plans'), $this->plansPayload([
            ['name' => 'Quarterly', 'payments' => [['name' => 'Upon enrollment'], ['name' => 'Q1']]],
        ]));

        $plan = $this->within($school, fn () => $school->paymentPlans()->with('payments')->firstOrFail());
        $q1 = $plan->payments->firstWhere('name', 'Q1');

        $this->actingAs($admin)->post($school->url('fees/plans'), $this->plansPayload([
            ['id' => $plan->id, 'name' => 'Quarterly', 'payments' => [['id' => $q1->id, 'name' => 'Q1']]],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(
            ['Q1'],
            $this->within($school, fn () => $school->planPayments()->pluck('name')->all()),
        );
    }

    public function test_removing_a_plan_students_are_on_hides_it_instead(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->actingAs($admin)->post($school->url('fees/plans'), $this->plansPayload([
            ['name' => 'Monthly', 'payments' => [['name' => 'June']]],
        ]));

        $plan = $this->within($school, fn () => $school->paymentPlans()->firstOrFail());

        $this->pretendSomethingReliesOnEverything();
        $this->actingAs($admin)->post($school->url("fees/plans/{$plan->id}/remove"))->assertRedirect();

        $this->assertNotNull($this->within($school, fn () => $school->paymentPlans()->findOrFail($plan->id))->hidden_at);
        $this->assertSame(0, $this->within($school, fn () => $school->paymentPlans()->inUse()->count()));
    }

    // ------------------------------------------------------------ due dates

    private function planWithPayments(School $school, User $admin): PaymentPlan
    {
        $this->actingAs($admin)->post($school->url('fees/plans'), $this->plansPayload([
            ['name' => 'Quarterly', 'payments' => [['name' => 'Q1'], ['name' => 'Q2']]],
        ]));

        return $this->within($school, fn () => $school->paymentPlans()->with('payments')->firstOrFail());
    }

    /**
     * A plan sent back as the payment plans screen sends it: names kept,
     * each payment with its date for one school year.
     *
     * @param  list<string|null>  $dates  one per payment, in order
     */
    private function datePlan(School $school, User $admin, PaymentPlan $plan, SchoolYear $year, array $dates): TestResponse
    {
        return $this->actingAs($admin)->post($school->url('fees/plans'), [
            'school_year_id' => $year->id,
            'plans' => [[
                'id' => $plan->id,
                'name' => $plan->name,
                'payments' => $plan->payments->values()->map(fn (PlanPayment $payment, int $index) => [
                    'id' => $payment->id,
                    'name' => $payment->name,
                    'due_on' => $dates[$index] ?? null,
                ])->all(),
            ]],
        ]);
    }

    /**
     * @return array<int, string> plan payment id to its date in that year
     */
    private function datesIn(School $school, SchoolYear $year): array
    {
        return $this->within(
            $school,
            fn () => $year->planPayments()->pluck('due_on', 'plan_payment_id')
                ->map(fn ($date) => $date->toDateString())->all(),
        );
    }

    public function test_a_due_date_is_kept_against_the_school_year_it_was_set_for(): void
    {
        [$school, $admin] = $this->openSchool();
        $plan = $this->planWithPayments($school, $admin);
        $year = $this->within($school, fn () => $school->activeSchoolYear);

        $this->datePlan($school, $admin, $plan, $year, ['2026-06-15', '2026-09-15'])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame([
            $plan->payments[0]->id => '2026-06-15',
            $plan->payments[1]->id => '2026-09-15',
        ], $this->datesIn($school, $year));
    }

    public function test_a_new_plan_and_the_dates_of_its_payments_are_saved_together(): void
    {
        [$school, $admin] = $this->openSchool();
        $year = $this->within($school, fn () => $school->activeSchoolYear);

        $this->actingAs($admin)->post($school->url('fees/plans'), [
            'school_year_id' => $year->id,
            'plans' => [[
                'id' => null,
                'name' => 'Quarterly',
                'payments' => [
                    ['id' => null, 'name' => 'Q1', 'due_on' => '2026-06-15'],
                    ['id' => null, 'name' => 'Q2', 'due_on' => '2026-09-15'],
                ],
            ]],
        ])->assertSessionHasNoErrors();

        $plan = $this->within($school, fn () => $school->paymentPlans()->with('payments')->sole());

        $this->assertSame([
            $plan->payments[0]->id => '2026-06-15',
            $plan->payments[1]->id => '2026-09-15',
        ], $this->datesIn($school, $year));
    }

    public function test_the_screen_opens_on_the_active_year_with_each_payments_date(): void
    {
        [$school, $admin] = $this->openSchool();
        $plan = $this->planWithPayments($school, $admin);
        $year = $this->within($school, fn () => $school->activeSchoolYear);

        $this->datePlan($school, $admin, $plan, $year, ['2026-06-15', null])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->get($school->url('fees/plans'))
            ->assertInertia(fn ($page) => $page
                ->component('School/Fees/Plans')
                ->where('schoolYear.id', $year->id)
                ->where('plans.0.payments.0.dueOn', '2026-06-15')
                // Unfinished, not refused.
                ->where('plans.0.payments.1.dueOn', null));
    }

    public function test_a_date_that_is_not_a_date_is_refused_against_its_payment(): void
    {
        [$school, $admin] = $this->openSchool();
        $plan = $this->planWithPayments($school, $admin);
        $year = $this->within($school, fn () => $school->activeSchoolYear);

        $this->datePlan($school, $admin, $plan, $year, ['someday'])
            ->assertSessionHasErrors('plans.0.payments.0.due_on');
    }

    public function test_clearing_a_due_date_removes_it(): void
    {
        [$school, $admin] = $this->openSchool();
        $plan = $this->planWithPayments($school, $admin);
        $year = $this->within($school, fn () => $school->activeSchoolYear);

        $this->datePlan($school, $admin, $plan, $year, ['2026-06-15']);
        $this->datePlan($school, $admin, $plan, $year, [null]);

        $this->assertSame(0, $this->within($school, fn () => $year->planPayments()->count()));
    }

    public function test_dates_saved_for_one_year_leave_the_other_years_alone(): void
    {
        [$school, $admin] = $this->openSchool();
        $plan = $this->planWithPayments($school, $admin);
        $thisYear = $this->within($school, fn () => $school->activeSchoolYear);
        $nextYear = $this->nextYear($school);

        $this->datePlan($school, $admin, $plan, $thisYear, ['2026-06-15', '2026-09-15']);
        $this->datePlan($school, $admin, $plan, $nextYear, ['2027-06-15', null]);

        $this->assertSame([
            $plan->payments[0]->id => '2026-06-15',
            $plan->payments[1]->id => '2026-09-15',
        ], $this->datesIn($school, $thisYear));

        $this->actingAs($admin)
            ->get($school->url("fees/plans?year={$nextYear->id}"))
            ->assertInertia(fn ($page) => $page
                ->where('schoolYear.id', $nextYear->id)
                ->where('plans.0.payments.0.dueOn', '2027-06-15'));
    }

    public function test_copy_from_previous_year_moves_every_date_on_a_year(): void
    {
        [$school, $admin] = $this->openSchool();
        $plan = $this->planWithPayments($school, $admin);
        $lastYear = $this->within($school, fn () => $school->activeSchoolYear);

        $this->datePlan($school, $admin, $plan, $lastYear, ['2026-06-15', '2026-09-15']);

        $nextYear = $this->nextYear($school);

        $this->actingAs($admin)->post($school->url('fees/plans/copy-due-dates'), [
            'school_year_id' => $nextYear->id,
        ])->assertRedirect();

        $this->assertSame([
            $plan->payments[0]->id => '2027-06-15',
            $plan->payments[1]->id => '2027-09-15',
        ], $this->datesIn($school, $nextYear));

        // Last year's dates are left exactly as they were.
        $this->assertSame(2, $this->within($school, fn () => $lastYear->planPayments()->count()));
    }

    public function test_copy_from_previous_year_is_not_offered_in_a_schools_first_year(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->planWithPayments($school, $admin);

        $this->actingAs($admin)
            ->get($school->url('fees/plans'))
            ->assertInertia(fn ($page) => $page->where('copyFrom', null));
    }

    public function test_copy_from_previous_year_is_offered_once_a_year_with_dates_sits_behind_this_one(): void
    {
        [$school, $admin] = $this->openSchool();
        $plan = $this->planWithPayments($school, $admin);
        $lastYear = $this->within($school, fn () => $school->activeSchoolYear);

        $this->datePlan($school, $admin, $plan, $lastYear, ['2026-06-15']);

        $nextYear = $this->nextYear($school);

        $this->actingAs($admin)
            ->get($school->url("fees/plans?year={$nextYear->id}"))
            ->assertInertia(fn ($page) => $page->where('copyFrom.name', $lastYear->name));
    }

    public function test_the_old_due_dates_address_leads_to_payment_plans_for_the_same_year(): void
    {
        [$school, $admin] = $this->openSchool();
        $nextYear = $this->nextYear($school);

        $this->actingAs($admin)
            ->get($school->url('fees/plans/due-dates'))
            ->assertRedirect($school->url('fees/plans'));

        $this->actingAs($admin)
            ->get($school->url("fees/plans/due-dates?year={$nextYear->id}"))
            ->assertRedirect($school->url("fees/plans?year={$nextYear->id}"));
    }

    private function nextYear(School $school): SchoolYear
    {
        return $this->within($school, fn () => SchoolYear::factory()->create([
            'school_id' => $school->id,
            'name' => '2027-2028',
            'starts_on' => '2027-06-01',
            'ends_on' => '2028-03-31',
        ]));
    }

    // ------------------------------------------------------- who may see it

    public function test_someone_without_manage_fee_setup_is_refused_both_screens(): void
    {
        [$school] = $this->openSchool();
        $teacher = $this->staffWith($school, 'Teacher');

        /*
         * Sent to the dashboard with a note rather than shown a bare error
         * page, which is what this codebase does with a page someone's
         * roles do not allow. See the exception handler in bootstrap/app.php.
         */
        $this->actingAs($teacher)->get($school->url('fees/items'))->assertRedirect($school->url());
        $this->actingAs($teacher)->get($school->url('fees/plans'))->assertRedirect($school->url());

        $this->actingAs($teacher)
            ->followingRedirects()
            ->get($school->url('fees/items'))
            ->assertInertia(fn ($page) => $page->where(
                'flash.warning',
                fn ($warning) => str_contains((string) $warning, 'do not have access'),
            ));
    }

    public function test_someone_without_manage_fee_setup_cannot_write_either_list(): void
    {
        [$school, $admin] = $this->openSchool();
        $item = $this->addItem($school, $admin, ['name' => 'Books']);
        $teacher = $this->staffWith($school, 'Teacher');

        $this->actingAs($teacher)
            ->post($school->url('fees/items'), $this->itemsPayload([['name' => 'Uniform']]))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->post(
                $school->url('fees/items'),
                $this->itemsPayload([['id' => $item->id, ...['name' => 'Uniform']]]),
            )
            ->assertForbidden();

        $this->actingAs($teacher)
            ->post($school->url('fees/categories'), ['categories' => []])
            ->assertForbidden();

        $this->actingAs($teacher)
            ->post($school->url("fees/items/{$item->id}/remove"))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->post($school->url('fees/plans'), $this->plansPayload([
                ['name' => 'Cash', 'payments' => [['name' => 'Upon enrollment']]],
            ]))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->post($school->url('fees/plans/copy-due-dates'), ['school_year_id' => 1])
            ->assertForbidden();

        $this->assertSame(1, $this->within($school, fn () => $school->feeItems()->count()));
    }

    public function test_the_fees_menu_is_only_offered_to_someone_who_may_open_it(): void
    {
        [$school, $admin] = $this->openSchool();
        $teacher = $this->staffWith($school, 'Teacher');

        $keys = fn ($menu) => collect($menu)->pluck('key')->all();

        $this->actingAs($admin)
            ->get($school->url())
            ->assertInertia(fn ($page) => $page->where(
                'school.menu',
                fn ($menu) => in_array('fees.items', $keys($menu), true)
                    && in_array('fees.plans', $keys($menu), true),
            ));

        $this->actingAs($teacher)
            ->get($school->url())
            ->assertInertia(fn ($page) => $page->where(
                'school.menu',
                fn ($menu) => ! in_array('fees.items', $keys($menu), true)
                    && ! in_array('fees.plans', $keys($menu), true),
            ));
    }

    public function test_the_permission_is_the_one_the_roles_screen_offers(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->asTeam($school, function () use ($admin) {
            // School Admin reaches it through the bypass rather than by
            // holding it, which is what keeps it from going stale.
            $this->assertTrue($admin->can(Permission::ManageFeeSetup->value));
        });
    }

    // --------------------------------------------------------- one school's

    public function test_one_schools_fee_setup_never_appears_at_another(): void
    {
        [$first, $firstAdmin] = $this->openSchool();

        $this->addItem($first, $firstAdmin, ['name' => 'Tuition']);
        $this->actingAs($firstAdmin)->post($first->url('fees/plans'), $this->plansPayload([
            ['name' => 'Quarterly', 'payments' => [['name' => 'Q1']]],
        ]));

        $second = $this->school(['subdomain' => 'bnhs', 'status' => SchoolStatus::Active]);
        $secondAdmin = $this->admin($second);

        $this->actingAs($secondAdmin)
            ->get($second->url('fees/items'))
            ->assertInertia(fn ($page) => $page->has('items', 0));

        $this->assertSame(0, $this->within($second, fn () => $second->feeItems()->count()));
        $this->assertSame(0, $this->within($second, fn () => $second->paymentPlans()->count()));
    }

    public function test_another_schools_fee_item_cannot_be_edited_or_removed(): void
    {
        [$first, $firstAdmin] = $this->openSchool();
        $theirs = $this->addItem($first, $firstAdmin, ['name' => 'Tuition']);

        $second = $this->school(['subdomain' => 'bnhs', 'status' => SchoolStatus::Active]);
        $secondAdmin = $this->admin($second);
        $this->addItem($second, $secondAdmin, ['name' => 'Books']);

        /*
         * An id from another school is looked up through this one, finds
         * nothing, and becomes a new row here, never an edit of theirs.
         */
        $this->actingAs($secondAdmin)
            ->post($second->url('fees/items'), $this->itemsPayload([
                ['id' => $theirs->id, 'name' => 'Stolen'],
            ]))
            ->assertRedirect();

        // Removing one of theirs is simply not found from this address.
        $this->actingAs($secondAdmin)
            ->post($second->url("fees/items/{$theirs->id}/remove"))
            ->assertNotFound();

        $untouched = $this->within($first, fn () => $first->feeItems()->findOrFail($theirs->id));

        $this->assertSame('Tuition', $untouched->name);
        $this->assertSame(
            ['Books', 'Stolen'],
            $this->within($second, fn () => $second->feeItems()->pluck('name')->all()),
        );
    }

    public function test_a_due_date_cannot_be_written_into_another_schools_year(): void
    {
        [$first, $firstAdmin] = $this->openSchool();
        $theirYear = $this->within($first, fn () => $first->activeSchoolYear);

        $second = $this->school(['subdomain' => 'bnhs', 'status' => SchoolStatus::Active]);
        $secondAdmin = $this->admin($second);
        $plan = $this->within($second, fn () => PaymentPlan::factory()->create(['school_id' => $second->id]));
        $payment = $this->within($second, fn () => PlanPayment::factory()->create([
            'school_id' => $second->id,
            'payment_plan_id' => $plan->id,
        ]));

        $this->actingAs($secondAdmin)->post($second->url('fees/plans'), [
            'school_year_id' => $theirYear->id,
            'plans' => [[
                'id' => $plan->id,
                'name' => $plan->name,
                'payments' => [['id' => $payment->id, 'name' => $payment->name, 'due_on' => '2026-06-15']],
            ]],
        ])->assertNotFound();

        $this->assertSame(0, $this->within($first, fn () => $theirYear->planPayments()->count()));
    }
}
