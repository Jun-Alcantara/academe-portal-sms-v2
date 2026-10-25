<?php

namespace Tests\Feature;

use App\Enums\DiscountKind;
use App\Enums\Permission;
use App\Enums\SchoolStatus;
use App\Enums\SetupStep;
use App\Fees\ApplyDiscounts;
use App\Models\FeeItem;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The discounts a school offers, written through the screen.
 *
 * The arithmetic itself is pinned down in Tests\Unit\ApplyDiscountsTest.
 * What is checked here is that what the screen saves is what that sum
 * reads: the order surviving a reload, and the fee items a discount names.
 */
class DiscountTypesTest extends TestCase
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

    private function feeItem(School $school, string $name): FeeItem
    {
        return $this->within($school, fn () => FeeItem::factory()->create(['school_id' => $school->id, 'name' => $name]));
    }

    /**
     * One discount, in the shape the screen sends it.
     *
     * @param  list<int>  $feeItemIds
     * @return array<string, mixed>
     */
    private function discount(string $name, DiscountKind $kind, int $amount, array $feeItemIds, ?int $id = null): array
    {
        return ['id' => $id, 'name' => $name, 'kind' => $kind->value, 'amount' => $amount, 'fee_item_ids' => $feeItemIds];
    }

    /**
     * A staff member whose only permission is the one given.
     */
    private function staffAllowedTo(School $school, Permission $permission): User
    {
        setPermissionsTeamId($school->id);
        $role = Role::create(['name' => 'Bursar', 'guard_name' => 'web', 'school_id' => $school->id]);
        $role->syncPermissions([$permission->value]);

        return $this->staffWith($school, 'Bursar');
    }

    public function test_someone_with_fee_setup_can_create_a_discount_for_some_fee_items(): void
    {
        [$school] = $this->openSchool();
        $tuition = $this->feeItem($school, 'Tuition');
        $bursar = $this->staffAllowedTo($school, Permission::ManageFeeSetup);

        $this->actingAs($bursar)
            ->post($school->url('fees/discounts'), ['discounts' => [
                $this->discount('Academic scholar', DiscountKind::Percentage, 50_00, [$tuition->id]),
            ]])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $saved = $this->within($school, fn () => $school->discountTypes()->with('feeItems')->sole());

        $this->assertSame('Academic scholar', $saved->name);
        $this->assertSame(DiscountKind::Percentage, $saved->kind);
        $this->assertSame(50_00, $saved->amount);
        $this->assertSame([$tuition->id], $saved->feeItems->pluck('id')->all());
    }

    public function test_the_order_is_kept_after_a_reload(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->feeItem($school, 'Tuition');

        $this->actingAs($admin)->post($school->url('fees/discounts'), ['discounts' => [
            $this->discount('Employee', DiscountKind::Fixed, 5_000_00, [$tuition->id]),
            $this->discount('Scholar', DiscountKind::Percentage, 50_00, [$tuition->id]),
        ]]);

        [$employee, $scholar] = $this->within($school, fn () => $school->discountTypes()->get())->all();

        // Dragged into the other order.
        $this->actingAs($admin)->post($school->url('fees/discounts'), ['discounts' => [
            $this->discount('Scholar', DiscountKind::Percentage, 50_00, [$tuition->id], $scholar->id),
            $this->discount('Employee', DiscountKind::Fixed, 5_000_00, [$tuition->id], $employee->id),
        ]])->assertSessionHasNoErrors();

        $this->actingAs($admin)
            ->get($school->url('fees/discounts'))
            ->assertInertia(fn ($page) => $page
                ->component('School/Fees/Discounts')
                ->where('discounts.0.name', 'Scholar')
                ->where('discounts.1.name', 'Employee')
                ->where('discounts.0.id', $scholar->id));
    }

    public function test_what_is_saved_gives_the_decisions_documents_worked_example(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->feeItem($school, 'Tuition');
        $books = $this->feeItem($school, 'Books');

        $this->actingAs($admin)->post($school->url('fees/discounts'), ['discounts' => [
            $this->discount('Employee', DiscountKind::Fixed, 5_000_00, [$tuition->id]),
            $this->discount('Scholar', DiscountKind::Percentage, 50_00, [$tuition->id]),
        ]]);

        $discounts = $this->within($school, fn () => $school->discountTypes()->with('feeItems')->get());
        $sum = new ApplyDiscounts;

        $this->assertSame(7_500_00, $sum->forFeeItem($tuition->id, 20_000_00, $discounts)['net']);
        $this->assertSame(3_000_00, $sum->forFeeItem($books->id, 3_000_00, $discounts)['net']);
    }

    public function test_a_discount_needs_a_name_an_amount_and_a_fee_item(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)
            ->post($school->url('fees/discounts'), ['discounts' => [
                ['id' => null, 'name' => '', 'kind' => 'percentage', 'amount' => 0, 'fee_item_ids' => []],
            ]])
            ->assertSessionHasErrors(['discounts.0.name', 'discounts.0.amount', 'discounts.0.fee_item_ids']);

        $this->assertSame(0, $this->within($school, fn () => $school->discountTypes()->count()));
    }

    public function test_a_percentage_cannot_be_more_than_a_hundred(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->feeItem($school, 'Tuition');

        $this->actingAs($admin)
            ->post($school->url('fees/discounts'), ['discounts' => [
                $this->discount('Too generous', DiscountKind::Percentage, 150_00, [$tuition->id]),
            ]])
            ->assertSessionHasErrors('discounts.0.amount');
    }

    public function test_two_discounts_cannot_share_a_name(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->feeItem($school, 'Tuition');

        $this->actingAs($admin)
            ->post($school->url('fees/discounts'), ['discounts' => [
                $this->discount('Sibling', DiscountKind::Percentage, 10_00, [$tuition->id]),
                $this->discount('sibling ', DiscountKind::Percentage, 5_00, [$tuition->id]),
            ]])
            ->assertSessionHasErrors('discounts.1.name');
    }

    public function test_a_discount_left_off_the_list_is_removed(): void
    {
        [$school, $admin] = $this->openSchool();
        $tuition = $this->feeItem($school, 'Tuition');

        $this->actingAs($admin)->post($school->url('fees/discounts'), ['discounts' => [
            $this->discount('Sibling', DiscountKind::Percentage, 10_00, [$tuition->id]),
        ]]);

        $this->actingAs($admin)->post($school->url('fees/discounts'), ['discounts' => []])->assertSessionHasNoErrors();

        $this->assertSame(0, $this->within($school, fn () => $school->discountTypes()->count()));
    }

    public function test_a_hidden_fee_item_cannot_be_ticked(): void
    {
        [$school, $admin] = $this->openSchool();
        $old = $this->feeItem($school, 'Old fee');
        $this->within($school, fn () => $old->update(['hidden_at' => now()]));

        $this->actingAs($admin)
            ->post($school->url('fees/discounts'), ['discounts' => [
                $this->discount('Sibling', DiscountKind::Percentage, 10_00, [$old->id]),
            ]])
            ->assertSessionHasErrors('discounts.0.fee_item_ids.0');
    }

    public function test_more_than_one_discount_per_student_starts_off_and_the_school_cannot_turn_it_on(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->assertFalse($school->allows_multiple_discounts);

        // Sent along with a save, it is simply not one of the things saved.
        $this->actingAs($admin)->post($school->url('fees/discounts'), [
            'discounts' => [],
            'allows_multiple_discounts' => true,
        ]);

        $this->assertFalse($school->fresh()->allows_multiple_discounts);
    }

    public function test_someone_without_the_permission_cannot_reach_or_save_it(): void
    {
        [$school] = $this->openSchool();
        $teacher = $this->staffWith($school, 'Teacher');
        $tuition = $this->feeItem($school, 'Tuition');

        // Sent to the dashboard with a note, as with every refused page.
        $this->actingAs($teacher)->get($school->url('fees/discounts'))->assertRedirect($school->url());

        $this->actingAs($teacher)
            ->post($school->url('fees/discounts'), ['discounts' => [
                $this->discount('Sibling', DiscountKind::Percentage, 10_00, [$tuition->id]),
            ]])
            ->assertForbidden();

        $this->actingAs($teacher)
            ->get($school->url())
            ->assertInertia(fn ($page) => $page->where(
                'school.menu',
                fn ($menu) => ! collect($menu)->pluck('key')->contains('fees.discounts'),
            ));

        $this->assertSame(0, $this->within($school, fn () => $school->discountTypes()->count()));
    }

    public function test_one_schools_discounts_never_appear_at_another(): void
    {
        [$first, $firstAdmin] = $this->openSchool();
        $tuition = $this->feeItem($first, 'Tuition');

        $this->actingAs($firstAdmin)->post($first->url('fees/discounts'), ['discounts' => [
            $this->discount('Sibling', DiscountKind::Percentage, 10_00, [$tuition->id]),
        ]]);
        $theirs = $this->within($first, fn () => $first->discountTypes()->sole());

        $second = $this->school(['subdomain' => 'bnhs', 'status' => SchoolStatus::Active]);
        $secondAdmin = $this->admin($second);
        $ours = $this->feeItem($second, 'Tuition');

        $this->actingAs($secondAdmin)
            ->get($second->url('fees/discounts'))
            ->assertInertia(fn ($page) => $page->has('discounts', 0));

        // Their fee item cannot be ticked from here.
        $this->actingAs($secondAdmin)
            ->post($second->url('fees/discounts'), ['discounts' => [
                $this->discount('Mine', DiscountKind::Percentage, 10_00, [$tuition->id]),
            ]])
            ->assertSessionHasErrors('discounts.0.fee_item_ids.0');

        // Their id becomes a new row here, never an edit of theirs.
        $this->actingAs($secondAdmin)
            ->post($second->url('fees/discounts'), ['discounts' => [
                $this->discount('Stolen', DiscountKind::Percentage, 99_00, [$ours->id], $theirs->id),
            ]])
            ->assertSessionHasNoErrors();

        $this->assertSame('Sibling', $this->within($first, fn () => $first->discountTypes()->sole()->name));
        $this->assertSame(['Stolen'], $this->within($second, fn () => $second->discountTypes()->pluck('name')->all()));
    }
}
