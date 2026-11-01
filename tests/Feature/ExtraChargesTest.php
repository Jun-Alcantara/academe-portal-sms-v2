<?php

namespace Tests\Feature;

use App\Enums\DiscountKind;
use App\Enums\Permission;
use App\Enums\SchoolYearStatus;
use App\Enums\StudentStatus;
use App\Models\FeeItem;
use App\Models\FeeItemOption;
use App\Models\Payment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentCharge;
use App\Models\StudentYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpEnrollment;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Single student charge (SV-045): adding a charge to one student during the
 * year, taking one back that was added by mistake, and how the charge shows
 * at the counter and on the student's page.
 *
 * Juan is enrolled in Grade 7 on Quarterly: Books ₱3,000 due at enrollment,
 * and Tuition ₱20,000 as four payments of ₱5,000. The school also sells a
 * Uniform in Small ₱500 and Medium ₱550, and charges for a lost ID, which
 * has no price anywhere.
 */
class ExtraChargesTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpEnrollment, SetsUpSchools;

    private Student $juan;

    private StudentYear $record;

    private User $cashier;

    private FeeItem $uniform;

    private FeeItemOption $medium;

    private FeeItem $lostId;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        [$this->juan, $this->record] = $this->approvedStudent();
        $this->enroll($this->registrar, $this->juan, $this->record)->assertSessionHasNoErrors();
        $this->cashier = $this->staffWith($this->school, 'Cashier');

        $this->within($this->school, function () {
            $this->uniform = FeeItem::query()->create(['school_id' => $this->school->id, 'name' => 'Uniform']);
            $this->uniform->options()->create(['school_id' => $this->school->id, 'name' => 'Small', 'price_centavos' => 500_00, 'position' => 0]);
            $this->medium = $this->uniform->options()->create(['school_id' => $this->school->id, 'name' => 'Medium', 'price_centavos' => 550_00, 'position' => 1]);
            $this->lostId = FeeItem::query()->create(['school_id' => $this->school->id, 'name' => 'Lost ID']);
        });
    }

    /**
     * Two medium uniforms for Juan, at the usual price unless told otherwise.
     *
     * @param  array<string, mixed>  $overrides
     */
    private function charge(array $overrides = [], ?User $by = null, ?Student $student = null): TestResponse
    {
        $student ??= $this->juan;

        return $this->actingAs($by ?? $this->cashier)->post($this->school->url("payments/charges/{$student->id}"), [
            'student_year_id' => $this->record->id,
            'fee_item_id' => $this->uniform->id,
            'fee_item_option_id' => $this->medium->id,
            'quantity' => 2,
            'amount' => 1_100_00,
            'reason' => null,
            'due_on' => today()->addWeek()->toDateString(),
            ...$overrides,
        ]);
    }

    private function lastCharge(): StudentCharge
    {
        return $this->within($this->school, fn () => StudentCharge::query()->where('is_extra', true)->latest('id')->firstOrFail()->load('installments'));
    }

    private function removeUrl(StudentCharge $charge, ?Student $student = null): string
    {
        return $this->school->url('payments/charges/'.($student ?? $this->juan)->id."/{$charge->id}/remove");
    }

    /**
     * The counter's Extra charges group for Juan, or null when there is none.
     *
     * @return array<string, mixed>|null
     */
    private function extrasAtTheCounter(): ?array
    {
        $plans = $this->actingAs($this->cashier)->get($this->school->url("payments/collect/{$this->juan->id}"))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('School/Payments/Record'))
            ->inertiaProps('plans');

        return collect($plans[0]['terms'] ?? [])->firstWhere('name', 'Extra charges');
    }

    /**
     * @param  array<int, int>  $lines  amount by installment id
     */
    private function pay(array $lines, string $orNumber = '1001'): TestResponse
    {
        return $this->actingAs($this->cashier)->post($this->school->url("payments/collect/{$this->juan->id}"), [
            'paid_by' => 'cash',
            'or_number' => $orNumber,
            'reference_number' => '',
            'paid_on' => today()->toDateString(),
            'amount' => array_sum($lines),
            'lines' => collect($lines)->map(fn (int $amount, int $id) => ['installment_id' => $id, 'amount' => $amount])->values()->all(),
        ]);
    }

    /** @return array<string, mixed> Juan's latest year as his page shows it */
    private function studentPageYear(?User $viewer = null): array
    {
        return $this->actingAs($viewer ?? $this->registrar)->get($this->school->url("students/{$this->juan->id}"))->inertiaProps('years')[0];
    }

    public function test_a_cashier_who_cannot_enroll_adds_a_charge_and_staff_without_add_charges_cannot(): void
    {
        $this->assertFalse($this->asTeam($this->school, fn () => $this->cashier->can(Permission::EnrollStudents->value)));

        $menu = collect($this->actingAs($this->cashier)->get($this->school->url())->inertiaProps('school.menu'))->pluck('key');
        $this->assertContains('payments.charges', $menu);
        $this->assertContains('payments.bulk_charges', $menu);

        $found = $this->get($this->school->url('payments/charges?search=juan'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('School/Payments/Charges/Index'))
            ->inertiaProps('students');
        $this->assertStringEndsWith("payments/charges/{$this->juan->id}", $found[0]['url']);

        $this->get($found[0]['url'])->assertOk()->assertInertia(fn ($page) => $page->component('School/Payments/Charges/Show'));
        $this->charge()
            ->assertSessionHasNoErrors()
            ->assertRedirect($this->school->url("payments/charges/{$this->juan->id}"))
            ->assertSessionHas('status', 'Charge added: Uniform (Medium) × 2, ₱1,100.00.');

        // The Registrar enrolls but does not add charges: no menu entry, no page, no saving.
        $menu = collect($this->actingAs($this->registrar)->get($this->school->url())->inertiaProps('school.menu'))->pluck('key');
        $this->assertNotContains('payments.charges', $menu);
        $this->assertNotContains('payments.bulk_charges', $menu);
        $this->get($this->school->url("payments/charges/{$this->juan->id}"))->assertRedirect($this->school->url());
        $this->charge(by: $this->registrar)->assertForbidden();
        $this->post($this->removeUrl($this->lastCharge()), ['reason' => 'Mistake.'])->assertForbidden();

        $this->assertSame(1, $this->within($this->school, fn () => StudentCharge::query()->where('is_extra', true)->count()));
    }

    public function test_the_screen_suggests_the_size_price_or_the_students_list_price(): void
    {
        $page = $this->actingAs($this->cashier)->get($this->school->url("payments/charges/{$this->juan->id}"))->inertiaProps();

        $this->assertSame([['id' => $this->record->id, 'label' => "{$this->year->name} · Grade 7"]], $page['years']);
        $items = collect($page['feeItems'])->keyBy('name');
        $this->assertSame(['Books', 'Lost ID', 'Tuition', 'Uniform'], $items->keys()->all());
        $this->assertSame([['Small', 500_00], ['Medium', 550_00]], array_map(fn (array $option) => [$option['name'], $option['price']], $items['Uniform']['options']));
        // Books is on Grade 7's list for Quarterly; a lost ID has no price anywhere.
        $this->assertSame([(string) $this->record->id => 3_000_00], (array) $items['Books']['listPrices']);
        $this->assertSame([], (array) $items['Lost ID']['listPrices']);
        $this->assertSame(today()->toDateString(), $page['today']);
        $this->assertSame([], $page['charges']);

        // The usual price for Medium × 2 is ₱1,100, kept as the original.
        $this->charge()->assertSessionHasNoErrors();
        $charge = $this->lastCharge();
        $this->assertSame(1_100_00, $charge->price_centavos);
        $this->assertSame(1_100_00, $charge->original_price_centavos);
        $this->assertSame(2, $charge->quantity);
        $this->assertNull($charge->price_reason);

        // Something with no price anywhere takes whatever is typed, no reason needed.
        $this->charge(['fee_item_id' => $this->lostId->id, 'fee_item_option_id' => null, 'quantity' => 1, 'amount' => 150_00])->assertSessionHasNoErrors();
        $this->assertNull($this->lastCharge()->original_price_centavos);
        $this->assertSame(150_00, $this->lastCharge()->price_centavos);
    }

    public function test_an_amount_that_differs_from_the_usual_price_needs_a_reason(): void
    {
        $this->charge(['amount' => 800_00])
            ->assertSessionHasErrors(['reason' => 'Say why the amount differs from the usual ₱1,100.00.']);
        $this->charge(['amount' => 800_00, 'reason' => '   '])->assertSessionHasErrors('reason');
        $this->assertSame(0, $this->within($this->school, fn () => StudentCharge::query()->where('is_extra', true)->count()));

        $this->charge(['amount' => 800_00, 'reason' => ' Sibling hand-me-down. '])->assertSessionHasNoErrors();

        $charge = $this->lastCharge();
        $this->assertSame(800_00, $charge->price_centavos);
        $this->assertSame(1_100_00, $charge->original_price_centavos);
        $this->assertSame('Sibling hand-me-down.', $charge->price_reason);
        $this->assertTrue($this->cashier->is($charge->addedBy));

        $row = $this->actingAs($this->cashier)->get($this->school->url("payments/charges/{$this->juan->id}"))->inertiaProps('charges')[0];
        $this->assertSame('Uniform (Medium) × 2', $row['label']);
        $this->assertSame([800_00, 1_100_00, 'Sibling hand-me-down.'], [$row['amount'], $row['original'], $row['reason']]);
        $this->assertSame($this->cashier->name, $row['addedBy']);
        $this->assertSame(today()->format('M j, Y'), $row['addedOn']);
        $this->assertSame(today()->addWeek()->format('M j, Y'), $row['dueOn']);
        $this->assertNotNull($row['removeUrl']);
    }

    public function test_the_size_must_be_picked_and_belong_to_the_item_and_the_due_date_cannot_be_past(): void
    {
        $this->charge(['fee_item_option_id' => null])->assertSessionHasErrors(['fee_item_option_id' => 'Pick the size of Uniform.']);

        $otherOption = $this->within($this->school, fn () => $this->lostId->options()->create(['school_id' => $this->school->id, 'name' => 'Plastic', 'price_centavos' => 100_00, 'position' => 0]));
        $this->charge(['fee_item_option_id' => $otherOption->id])->assertSessionHasErrors('fee_item_option_id');

        $this->charge(['due_on' => today()->subDay()->toDateString()])
            ->assertSessionHasErrors(['due_on' => 'The due date cannot be before today.']);
        $this->charge(['quantity' => 0])->assertSessionHasErrors('quantity');

        $this->assertSame(0, $this->within($this->school, fn () => StudentCharge::query()->where('is_extra', true)->count()));

        $this->charge(['due_on' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->assertSame(today()->toDateString(), $this->lastCharge()->installments->first()->due_on->toDateString());
    }

    public function test_a_student_who_is_not_enrolled_or_a_closed_year_takes_no_charge(): void
    {
        [$pedro, $pedroYear] = $this->approvedStudent('Pedro', email: 'pedro.parent@example.com');

        $this->assertSame([], $this->actingAs($this->cashier)->get($this->school->url("payments/charges/{$pedro->id}"))->inertiaProps('years'));
        $this->charge(['student_year_id' => $pedroYear->id], student: $pedro)
            ->assertSessionHasErrors(['charge' => "{$pedro->fullName()} is not enrolled for {$this->year->name}, so nothing can be charged to them for it."]);

        // Juan's record from an earlier, closed year, where he was enrolled.
        $old = $this->within($this->school, function () {
            $earlier = SchoolYear::factory()->create([
                'school_id' => $this->school->id,
                'name' => '2025-2026',
                'starts_on' => '2025-06-01',
                'ends_on' => '2026-03-31',
                'status' => SchoolYearStatus::Closed,
            ]);

            return StudentYear::factory()->create([
                'school_id' => $this->school->id,
                'student_id' => $this->juan->id,
                'school_year_id' => $earlier->id,
                'grade_level_id' => $this->record->grade_level_id,
                'status' => StudentStatus::Enrolled,
            ]);
        });

        $this->assertSame([$this->record->id], array_column(
            $this->actingAs($this->cashier)->get($this->school->url("payments/charges/{$this->juan->id}"))->inertiaProps('years'),
            'id',
        ));
        $this->charge(['student_year_id' => $old->id])
            ->assertSessionHasErrors(['charge' => '2025-2026 has closed, so it takes no new charges.']);
        // Another student's record is not Juan's to charge.
        $this->charge(['student_year_id' => $pedroYear->id])->assertSessionHasErrors('student_year_id');

        $this->assertSame(0, $this->within($this->school, fn () => StudentCharge::query()->where('is_extra', true)->count()));
    }

    public function test_a_discount_on_the_fee_item_does_not_lower_the_charge(): void
    {
        $this->discountType('Uniform help', DiscountKind::Percentage, 5000, ['Uniform', 'Tuition']);
        $officer = $this->enrollerWithDiscounts();
        $type = $this->within($this->school, fn () => $this->school->discountTypes()->sole());

        $this->charge()->assertSessionHasNoErrors();
        $this->actingAs($officer)
            ->post($this->school->url("students/{$this->juan->id}/years/{$this->record->id}/discounts"), ['discount_type_id' => $type->id])
            ->assertSessionHasNoErrors();

        $owed = $this->owed($this->record);
        $this->assertSame(10_000_00, $owed['Tuition']);
        $this->assertSame(1_100_00, $owed['Uniform (Medium) × 2']);
    }

    public function test_the_charge_shows_at_the_counter_as_extra_charges_and_paying_it_updates_the_status(): void
    {
        $this->charge()->assertSessionHasNoErrors();
        $this->charge(['fee_item_id' => $this->lostId->id, 'fee_item_option_id' => null, 'quantity' => 1, 'amount' => 150_00, 'due_on' => today()->addDays(3)->toDateString()])
            ->assertSessionHasNoErrors();

        $extras = $this->extrasAtTheCounter();
        $this->assertNotNull($extras);
        $this->assertSame(1_250_00, $extras['amount']);
        $this->assertFalse($extras['atEnrollment']);
        // The soonest due comes first, each with its own date.
        $this->assertSame(['Lost ID', 'Uniform (Medium) × 2'], array_column($extras['items'], 'feeItem'));
        $this->assertSame([today()->addDays(3)->format('M j, Y'), today()->addWeek()->format('M j, Y')], array_column($extras['items'], 'dueOn'));
        $this->assertSame(today()->addDays(3)->format('M j, Y'), $extras['dueOn']);
        // After the plan's own payments.
        $plans = $this->actingAs($this->cashier)->get($this->school->url("payments/collect/{$this->juan->id}"))->inertiaProps('plans');
        $this->assertSame('Extra charges', last($plans[0]['terms'])['name']);

        // Everything but the extras paid: still Partially paid.
        $regular = $this->within($this->school, fn () => $this->fresh($this->record)->charges->where('is_extra', false)
            ->flatMap->installments->mapWithKeys(fn ($item) => [$item->id => $item->amount_centavos])->all());
        $this->pay($regular)->assertSessionHasNoErrors();
        $this->assertSame('Partially paid', $this->studentPageYear()['paymentStatus']);

        $this->pay(collect($extras['items'])->mapWithKeys(fn (array $item) => [$item['id'] => $item['amount']])->all(), '1002')
            ->assertSessionHasNoErrors();

        $this->assertSame(1_250_00, $this->within($this->school, fn () => Payment::query()->latest('id')->firstOrFail()->amount_centavos));
        $this->assertSame('Fully paid', $this->studentPageYear()['paymentStatus']);
        $this->assertSame([], $this->actingAs($this->cashier)->get($this->school->url("payments/collect/{$this->juan->id}"))->inertiaProps('plans'));
    }

    public function test_each_extra_charge_at_the_counter_is_overdue_by_its_own_date(): void
    {
        $this->charge(['fee_item_id' => $this->lostId->id, 'fee_item_option_id' => null, 'quantity' => 1, 'amount' => 150_00, 'due_on' => today()->addDays(3)->toDateString()])
            ->assertSessionHasNoErrors();
        $this->charge(['due_on' => today()->addMonth()->toDateString()])->assertSessionHasNoErrors();

        $this->travel(10)->days();

        $extras = $this->extrasAtTheCounter();
        // The group is late because the lost ID is; the uniform is not due for weeks yet.
        $this->assertTrue($extras['overdue']);
        $this->assertSame(['Lost ID' => true, 'Uniform (Medium) × 2' => false], array_column($extras['items'], 'overdue', 'feeItem'));
    }

    public function test_a_paid_up_extra_charges_group_shows_a_charged_ones_date_not_a_removed_ones(): void
    {
        $this->charge(['fee_item_id' => $this->lostId->id, 'fee_item_option_id' => null, 'quantity' => 1, 'amount' => 150_00, 'due_on' => today()->addDays(3)->toDateString()])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->cashier)->post($this->removeUrl($this->lastCharge()), ['reason' => 'Found the ID.'])->assertSessionHasNoErrors();
        $this->charge()->assertSessionHasNoErrors();
        $uniform = $this->lastCharge()->installments->first();
        $this->pay([$uniform->id => $uniform->amount_centavos])->assertSessionHasNoErrors();

        $plans = $this->actingAs($this->registrar)->get($this->school->url("students/{$this->juan->id}"))->inertiaProps('plans');
        $extras = collect($plans[0]['terms'])->firstWhere('name', 'Extra charges');

        $this->assertSame(today()->addWeek()->format('M j, Y'), $extras['dueOn']);
    }

    public function test_an_unpaid_charge_is_removed_with_a_reason_and_stays_listed(): void
    {
        $this->charge()->assertSessionHasNoErrors();
        $charge = $this->lastCharge();

        $this->actingAs($this->cashier)->post($this->removeUrl($charge), ['reason' => ''])->assertSessionHasErrors('reason');

        $this->post($this->removeUrl($charge), ['reason' => 'Charged the wrong student.'])
            ->assertSessionHasNoErrors()
            ->assertRedirect($this->school->url("payments/charges/{$this->juan->id}"))
            ->assertSessionHas('status', 'Uniform (Medium) × 2 removed. It is no longer owed.');

        $charge = $this->lastCharge();
        $this->assertTrue($charge->isRemoved());
        $this->assertSame('Charged the wrong student.', $charge->removal_reason);
        $this->assertTrue($this->cashier->is($charge->removedBy));
        $this->assertSame(0, $this->owed($this->record)['Uniform (Medium) × 2']);
        $this->assertNull($this->extrasAtTheCounter());

        $row = $this->get($this->school->url("payments/charges/{$this->juan->id}"))->inertiaProps('charges')[0];
        $this->assertSame(['by' => $this->cashier->name, 'on' => today()->format('M j, Y'), 'reason' => 'Charged the wrong student.'], $row['removed']);
        $this->assertNull($row['removeUrl']);

        $this->post($this->removeUrl($charge), ['reason' => 'Again.'])
            ->assertSessionHasErrors(['charge' => 'Uniform (Medium) × 2 has already been removed.']);

        // Removed, it counts for nothing on the student's page either.
        $year = $this->studentPageYear();
        $this->assertNotNull($year['extraCharges'][0]['removed']);
        $this->assertNotContains('Extra charges', array_column($year['payments'], 'name'));
    }

    public function test_a_charge_paid_towards_cannot_be_removed_until_the_payment_is_voided(): void
    {
        $this->charge()->assertSessionHasNoErrors();
        $charge = $this->lastCharge();
        $this->pay([$charge->installments->first()->id => 300_00])->assertSessionHasNoErrors();
        $payment = $this->within($this->school, fn () => Payment::query()->latest('id')->firstOrFail());

        $this->actingAs($this->cashier)->post($this->removeUrl($charge), ['reason' => 'Mistake.'])
            ->assertSessionHasErrors(['charge' => 'Uniform (Medium) × 2 has been paid towards. Void that payment first, then remove the charge.']);
        $this->assertFalse($this->lastCharge()->isRemoved());

        // The cashier sees the payment but may not void it; the admin may.
        $row = $this->get($this->school->url("payments/charges/{$this->juan->id}"))->inertiaProps('charges')[0];
        $this->assertSame(300_00, $row['paid']);
        $this->assertSame(['1001'], array_column($row['payments'], 'orNumber'));
        $this->assertNull($row['payments'][0]['voidUrl']);

        $admin = $this->admin($this->school);
        $row = $this->actingAs($admin)->get($this->school->url("payments/charges/{$this->juan->id}"))->inertiaProps('charges')[0];
        $this->assertSame($this->school->url("payments/{$payment->id}/void"), $row['payments'][0]['voidUrl']);

        $this->post($row['payments'][0]['voidUrl'], ['reason' => 'Paid for the wrong thing.'])->assertSessionHasNoErrors();

        $row = $this->get($this->school->url("payments/charges/{$this->juan->id}"))->inertiaProps('charges')[0];
        $this->assertSame([], $row['payments']);
        $this->post($this->removeUrl($charge), ['reason' => 'Mistake.'])->assertSessionHasNoErrors();
        $this->assertTrue($this->lastCharge()->isRemoved());
    }

    public function test_only_this_students_extra_charges_can_be_removed_here(): void
    {
        [$pedro, $pedroYear] = $this->approvedStudent('Pedro', email: 'pedro.parent@example.com');
        $this->enroll($this->registrar, $pedro, $pedroYear)->assertSessionHasNoErrors();

        $this->charge()->assertSessionHasNoErrors();
        $juans = $this->lastCharge();
        $tuition = $this->within($this->school, fn () => $this->record->charges()->where('is_extra', false)->firstOrFail());

        $this->actingAs($this->cashier)->post($this->removeUrl($juans, $pedro), ['reason' => 'Mistake.'])->assertNotFound();
        $this->post($this->removeUrl($tuition), ['reason' => 'Mistake.'])->assertNotFound();

        $this->assertFalse($this->lastCharge()->isRemoved());
    }

    public function test_the_students_page_lists_the_years_extra_charges_apart(): void
    {
        $this->charge(['amount' => 800_00, 'reason' => 'Sibling hand-me-down.'])->assertSessionHasNoErrors();

        $year = $this->studentPageYear();

        $this->assertNotContains('Uniform (Medium) × 2', array_column($year['charges'], 'label'));
        $this->assertCount(1, $year['extraCharges']);
        $extra = $year['extraCharges'][0];
        $this->assertSame([800_00, 1_100_00, 'Sibling hand-me-down.'], [$extra['amount'], $extra['original'], $extra['reason']]);
        $this->assertSame([$this->cashier->name, today()->format('M j, Y')], [$extra['addedBy'], $extra['addedOn']]);
        $this->assertSame(today()->addWeek()->format('M j, Y'), $extra['dueOn']);
        // Shown, not managed, on the student's page.
        $this->assertNull($extra['removeUrl']);
        $this->assertSame([], $extra['payments']);

        $extrasGroup = collect($year['payments'])->firstWhere('name', 'Extra charges');
        $this->assertSame(800_00, $extrasGroup['amount']);
        $this->assertSame('Extra charges', last($year['payments'])['name']);

        // The Registrar cannot add charges, so no way to manage them from here; the admin can.
        $this->assertNull($year['chargesUrl']);
        $this->assertSame(
            $this->school->url("payments/charges/{$this->juan->id}"),
            $this->studentPageYear($this->admin($this->school))['chargesUrl'],
        );
    }

    public function test_cancelling_an_enrollment_takes_its_unpaid_extra_charges_with_it(): void
    {
        $this->charge()->assertSessionHasNoErrors();
        $cancelUrl = $this->school->url("students/{$this->juan->id}/years/{$this->record->id}/cancel");

        // Paid towards, cancelling is still refused.
        $this->pay([$this->lastCharge()->installments->first()->id => 100_00])->assertSessionHasNoErrors();
        $this->actingAs($this->registrar)->post($cancelUrl, ['reason' => 'Wrong section.'])->assertSessionHasErrors();

        $payment = $this->within($this->school, fn () => Payment::query()->latest('id')->firstOrFail());
        $this->actingAs($this->admin($this->school))->post($this->school->url("payments/{$payment->id}/void"), ['reason' => 'Refunded.']);

        $this->actingAs($this->registrar)->post($cancelUrl, ['reason' => 'Wrong section.'])->assertSessionHasNoErrors();

        $this->assertSame(StudentStatus::PendingEnrollment, $this->fresh($this->record)->status);
        $this->assertSame(0, $this->within($this->school, fn () => StudentCharge::query()->where('student_year_id', $this->record->id)->count()));
    }
}
