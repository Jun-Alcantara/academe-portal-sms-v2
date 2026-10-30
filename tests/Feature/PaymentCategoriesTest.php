<?php

namespace Tests\Feature;

use App\Enums\SetupStep;
use App\Models\PaymentCategory;
use App\Models\PaymentInstructionMethod;
use App\Models\School;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The school's own list of how money reaches it, which the cashier and the
 * payment methods on Payment Settings pick from. Cash is built in.
 */
class PaymentCategoriesTest extends TestCase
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

    /** @return list<string> */
    private function offered(School $school): array
    {
        return $this->within($school, fn () => $school->paymentCategories()->offered()->pluck('name')->all());
    }

    private function category(School $school, string $name): PaymentCategory
    {
        return $this->within($school, fn () => $school->paymentCategories()->where('name', $name)->sole());
    }

    /**
     * @param  list<array{0: int|null, 1: string}>  $categories  id and name, Cash left out
     */
    private function saveCategories(User $user, School $school, array $categories): TestResponse
    {
        return $this->actingAs($user)->post($school->url('settings/payment-categories'), [
            'categories' => array_map(fn (array $category) => ['id' => $category[0], 'name' => $category[1]], $categories),
        ]);
    }

    public function test_a_new_school_starts_with_cash_built_in_and_the_common_ones(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->assertSame(['Cash', 'Bank Transfer', 'Check', 'E-Wallet'], $this->offered($school));
        $this->assertTrue($this->category($school, 'Cash')->is_cash);

        $page = $this->actingAs($admin)->get($school->url('settings/payment-categories'))->assertOk()->inertiaProps();

        // Cash is not on the editable list at all.
        $this->assertSame(['Bank Transfer', 'Check', 'E-Wallet'], array_column($page['categories'], 'name'));
    }

    public function test_the_school_can_add_rename_reorder_and_remove_while_cash_stays_first(): void
    {
        [$school, $admin] = $this->openSchool();
        $eWallet = $this->category($school, 'E-Wallet');
        $check = $this->category($school, 'Check');

        $this->saveCategories($admin, $school, [
            [$eWallet->id, 'E-Wallet'],
            [null, 'ShopeePay'],
            [$check->id, 'Cheque'],
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Cash', 'E-Wallet', 'ShopeePay', 'Cheque'], $this->offered($school));
        $this->assertTrue($check->is($this->category($school, 'Cheque')));
        // Nothing used them, so they are gone for good.
        $this->assertSame(4, $this->within($school, fn () => $school->paymentCategories()->count()));
    }

    public function test_a_used_category_is_hidden_not_deleted_and_comes_back_when_typed_again(): void
    {
        [$school, $admin] = $this->openSchool();
        $check = $this->category($school, 'Check');
        $this->within($school, fn () => PaymentInstructionMethod::factory()->create([
            'school_id' => $school->id, 'name' => 'Metrobank', 'payment_category_id' => $check->id,
        ]));

        $this->saveCategories($admin, $school, [[null, 'GCash']])->assertSessionHasNoErrors();

        $this->assertSame(['Cash', 'GCash'], $this->offered($school));
        $this->assertNotNull($check->fresh()->hidden_at);

        $this->saveCategories($admin, $school, [[null, 'GCash'], [null, 'check']])->assertSessionHasNoErrors();

        $this->assertNull($check->fresh()->hidden_at);
        $this->assertSame(['Cash', 'GCash', 'check'], $this->offered($school));
    }

    public function test_names_cannot_repeat_or_be_a_second_cash(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->saveCategories($admin, $school, [[null, 'GCash'], [null, ' gcash '], [null, 'CASH'], [null, '']])
            ->assertSessionHasErrors([
                'categories.1.name' => 'You already have a category with this name.',
                'categories.2.name' => 'Cash is already on the list.',
                'categories.3.name' => 'Give every category a name.',
            ]);

        $this->assertSame(PaymentCategory::STARTING, $this->offered($school));
    }

    public function test_another_schools_category_cannot_be_renamed_from_here(): void
    {
        [$school, $admin] = $this->openSchool();
        $other = School::factory()->create(['subdomain' => 'other']);
        $theirs = $this->category($other, 'E-Wallet');

        $this->saveCategories($admin, $school, [[$theirs->id, 'Stolen']])->assertSessionHasNoErrors();

        $this->assertSame('E-Wallet', $theirs->fresh()->name);
        $this->assertSame(['Cash', 'Stolen'], $this->offered($school));
    }

    public function test_only_staff_who_manage_payment_settings_can_open_it(): void
    {
        [$school] = $this->openSchool();
        $cashier = $this->staffWith($school, 'Cashier');

        $this->actingAs($cashier)->get($school->url('settings/payment-categories'))->assertRedirect($school->url());
        $this->saveCategories($cashier, $school, [])->assertForbidden();
    }
}
