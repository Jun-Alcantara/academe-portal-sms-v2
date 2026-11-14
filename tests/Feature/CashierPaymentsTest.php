<?php

namespace Tests\Feature;

use App\Enums\DiscountKind;
use App\Enums\SchoolYearStatus;
use App\Enums\StudentStatus;
use App\Mail\PaymentRecorded;
use App\Mail\PaymentVoided;
use App\Models\DiscountType;
use App\Models\Payment;
use App\Models\PaymentCategory;
use App\Models\PaymentInstructionMethod;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentInstallment;
use App\Models\StudentYear;
use App\Models\User;
use App\Payments\OpenItems;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpEnrollment;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The cashier's counter: finding a student, writing down what the family
 * paid against what they owe, voiding a payment made by mistake, and the
 * list of the day's payments.
 *
 * Juan is enrolled in Grade 7 on Quarterly: Books ₱3,000 due at enrollment,
 * and Tuition ₱20,000 as four payments of ₱5,000.
 */
class CashierPaymentsTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpEnrollment, SetsUpSchools;

    private Student $juan;

    private StudentYear $record;

    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        [$this->juan, $this->record] = $this->approvedStudent();
        $this->enroll($this->registrar, $this->juan, $this->record)->assertSessionHasNoErrors();
        $this->cashier = $this->staffWith($this->school, 'Cashier');
    }

    private function category(string $name, ?School $school = null): PaymentCategory
    {
        $school ??= $this->school;

        return $this->within($school, fn () => $school->paymentCategories()->where('name', $name)->sole());
    }

    /** One of the school's payment methods on Payment Settings, in the given category. */
    private function method(string $name, ?string $category, ?School $school = null): PaymentInstructionMethod
    {
        $school ??= $this->school;

        return $this->within($school, fn () => PaymentInstructionMethod::factory()->create([
            'school_id' => $school->id,
            'name' => $name,
            'payment_category_id' => $category === null ? null : $this->category($category, $school)->id,
        ]));
    }

    /**
     * Juan's open items, oldest first, by label: "Books · Due at enrollment".
     *
     * @return array<string, StudentInstallment>
     */
    private function items(?Student $student = null): array
    {
        $student ??= $this->juan;

        return $this->within($this->school, fn () => app(OpenItems::class)->of($student)
            ->mapWithKeys(fn (StudentInstallment $item) => ["{$item->charge->label()} · {$item->name}" => $item])
            ->all());
    }

    /**
     * @param  array<string, int>  $lines  amount by item label
     * @param  array<string, mixed>  $overrides
     */
    private function pay(array $lines, array $overrides = [], ?User $by = null, ?Student $student = null): TestResponse
    {
        $student ??= $this->juan;
        $items = $this->items($student);

        return $this->actingAs($by ?? $this->cashier)->post($this->school->url("payments/collect/{$student->id}"), [
            'paid_by' => 'cash',
            'or_number' => '1001',
            'reference_number' => '',
            'paid_on' => today()->toDateString(),
            'amount' => array_sum($lines),
            'lines' => collect($lines)->map(fn (int $amount, string $label) => [
                'installment_id' => $items[$label]->id,
                'amount' => $amount,
            ])->values()->all(),
            ...$overrides,
        ]);
    }

    private function paid(string $label): int
    {
        return $this->within($this->school, fn () => StudentInstallment::query()
            ->whereHas('charge', fn ($query) => $query->where('student_year_id', $this->record->id))
            ->get()
            ->first(fn (StudentInstallment $item) => "{$item->charge->label()} · {$item->name}" === $label)
            ->paid_centavos);
    }

    private function lastPayment(): Payment
    {
        return $this->within($this->school, fn () => Payment::query()->latest('id')->firstOrFail());
    }

    public function test_the_cashier_finds_a_student_and_sees_what_they_owe_in_plan_order(): void
    {
        $found = $this->actingAs($this->cashier)
            ->get($this->school->url('payments/collect?search=juan'))
            ->assertOk()
            ->inertiaProps('students');

        $this->assertSame([23_000_00], array_column($found, 'owed'));

        $page = $this->get($found[0]['url'])->assertOk()->inertiaProps();

        $this->assertSame(23_000_00, array_sum(array_column($page['items'], 'left')));
        // What is due at enrollment comes first, then the plan's payments in order.
        $this->assertSame(
            ['Books · Due at enrollment', 'Tuition · Q1', 'Tuition · Q2', 'Tuition · Q3', 'Tuition · Q4'],
            array_column($page['items'], 'label'),
        );

        $this->assertCount(1, $page['plans']);
        $this->assertStringStartsWith('Quarterly · ', $page['plans'][0]['title']);
        $terms = $page['plans'][0]['terms'];
        $this->assertSame(['Due at enrollment', 'Q1', 'Q2', 'Q3', 'Q4'], array_column($terms, 'name'));
        $this->assertSame([true, false, false, false, false], array_column($terms, 'atEnrollment'));
        $this->assertSame([3_000_00, 5_000_00, 5_000_00, 5_000_00, 5_000_00], array_column($terms, 'amount'));
        // Each payment lists its items by the same ids the open items carry.
        $this->assertSame(
            array_column($page['items'], 'id'),
            collect($terms)->flatMap(fn (array $term) => array_column($term['items'], 'id'))->all(),
        );
        // A cashier cannot open the student's page, so no link to it.
        $this->assertNull($page['student']['url']);
        $this->assertSame([['value' => 'cash', 'label' => 'Cash', 'name' => 'Cash', 'isCash' => true]], $page['paidBy']);
    }

    public function test_paid_payments_stay_in_the_plan_and_a_paid_up_year_drops_out(): void
    {
        $this->pay(['Books · Due at enrollment' => 3_000_00, 'Tuition · Q1' => 1_000_00])->assertSessionHasNoErrors();

        $page = $this->actingAs($this->cashier)->get($this->school->url("payments/collect/{$this->juan->id}"))->inertiaProps();
        $terms = collect($page['plans'][0]['terms'])->keyBy('name');

        $this->assertSame(3_000_00, $terms['Due at enrollment']['paid']);
        $this->assertSame(3_000_00, $terms['Due at enrollment']['amount']);
        $this->assertSame(1_000_00, $terms['Q1']['paid']);
        $this->assertCount(5, $terms);
        // A payment lists its fee items, the paid ones too, so they can be shown struck through.
        $this->assertSame([['feeItem' => 'Books', 'amount' => 3_000_00, 'paid' => 3_000_00]], array_map(
            fn (array $item) => array_diff_key($item, ['id' => true, 'feeItemId' => true, 'dueOn' => true, 'overdue' => true]),
            $terms['Due at enrollment']['items'],
        ));
        $this->assertSame(1_000_00, $terms['Q1']['items'][0]['paid']);
        $this->assertNotContains('Books · Due at enrollment', array_column($page['items'], 'label'));

        $this->pay(array_map(fn (StudentInstallment $item) => $item->amount_centavos - $item->paid_centavos, $this->items()), ['or_number' => '1002'])
            ->assertSessionHasNoErrors();

        $this->assertSame([], $this->get($this->school->url("payments/collect/{$this->juan->id}"))->inertiaProps('plans'));
    }

    public function test_recording_a_payment_pays_the_items_and_emails_the_family(): void
    {
        $this->pay(['Books · Due at enrollment' => 3_000_00, 'Tuition · Q1' => 2_000_00])
            ->assertSessionHasNoErrors()
            ->assertRedirect($this->school->url("payments/collect/{$this->juan->id}"));

        $payment = $this->lastPayment();
        $this->assertSame(5_000_00, $payment->amount_centavos);
        $this->assertSame('Cash', $payment->category_name);
        $this->assertNull($payment->reference_number);
        $this->assertTrue($this->cashier->is($payment->recordedBy));
        $this->assertSame(3_000_00, $this->paid('Books · Due at enrollment'));
        $this->assertSame(2_000_00, $this->paid('Tuition · Q1'));
        $this->assertSame(['Books · Due at enrollment', 'Tuition · Q1'], $payment->lines->pluck('label')->all());

        Mail::assertSent(PaymentRecorded::class, fn (PaymentRecorded $mail) => $mail->hasTo('maria.santos@example.com')
            && $mail->payment->is($payment));

        $email = (new PaymentRecorded($payment))->render();
        foreach (['₱5,000.00', 'Invoice no.', '1001', 'Books · Due at enrollment', '₱2,000.00', 'Juan'] as $expected) {
            $this->assertStringContainsString($expected, $email);
        }

        // The plain-text copy is built separately from the HTML one, and is
        // what failed when it was left out of this check.
        (new PaymentRecorded($payment))
            ->assertSeeInText('Invoice no.')
            ->assertSeeInText('1001')
            ->assertSeeInText('Cash');

        $years = $this->actingAs($this->registrar)->get($this->school->url("students/{$this->juan->id}"))->inertiaProps('years');
        $this->assertSame('Partially paid', $years[0]['paymentStatus']);
    }

    public function test_paying_everything_ahead_of_time_makes_the_student_fully_paid(): void
    {
        $this->pay(array_map(fn (StudentInstallment $item) => $item->amount_centavos, $this->items()))->assertSessionHasNoErrors();

        $this->assertSame([], $this->items());
        $years = $this->actingAs($this->registrar)->get($this->school->url("students/{$this->juan->id}"))->inertiaProps('years');
        $this->assertSame('Fully paid', $years[0]['paymentStatus']);
    }

    public function test_the_amounts_must_add_up_and_never_be_more_than_what_is_owed(): void
    {
        $this->pay(['Tuition · Q1' => 2_000_00], ['amount' => 2_500_00])
            ->assertSessionHasErrors(['amount' => 'The items add up to ₱2,000.00, but the total received is ₱2,500.00.']);

        $this->pay(['Tuition · Q1' => 6_000_00])
            ->assertSessionHasErrors(['lines.0.amount' => 'Only ₱5,000.00 is left on Tuition · Q1.']);

        $this->pay(['Tuition · Q1' => 5_000_00], ['amount' => 23_000_01])
            ->assertSessionHasErrors(['amount' => 'The student owes ₱23,000.00 in all, so a payment of ₱23,000.01 is too much.']);

        $this->pay(['Tuition · Q1' => 1_000_00], ['lines' => [['installment_id' => 999_999, 'amount' => 1_000_00]]])
            ->assertSessionHasErrors('lines');

        $this->assertSame(0, $this->within($this->school, fn () => Payment::query()->count()));
        $this->assertSame(0, $this->paid('Tuition · Q1'));
        Mail::assertNotSent(PaymentRecorded::class);
    }

    public function test_the_counter_lists_only_the_payments_its_own_cashier_recorded_newest_first(): void
    {
        $admin = $this->admin($this->school);
        $this->pay(['Tuition · Q1' => 1_000_00], ['or_number' => '1001'])->assertSessionHasNoErrors();
        $this->pay(['Tuition · Q1' => 2_000_00], ['or_number' => '1002'], by: $admin)->assertSessionHasNoErrors();
        $this->pay(['Tuition · Q1' => 500_00], ['or_number' => '1003'])->assertSessionHasNoErrors();

        $recent = $this->actingAs($this->cashier)
            ->get($this->school->url('payments/collect'))
            ->assertOk()
            ->inertiaProps('recentPayments');

        $this->assertSame(['1003', '1001'], array_column($recent, 'orNumber'));
        $this->assertSame([500_00, 1_000_00], array_column($recent, 'amount'));
        $this->assertStringEndsWith("payments/collect/{$this->juan->id}", $recent[0]['url']);
    }

    public function test_an_or_number_is_never_used_twice_not_even_after_a_void(): void
    {
        $this->pay(['Tuition · Q1' => 1_000_00], ['or_number' => 'A-1001'])->assertSessionHasNoErrors();
        $this->pay(['Tuition · Q1' => 1_000_00], ['or_number' => ' a-1001 '])
            ->assertSessionHasErrors(['or_number' => 'Invoice no. a-1001 has already been used. Check the number on the invoice.']);

        $admin = $this->admin($this->school);
        $this->actingAs($admin)->post($this->school->url("payments/{$this->lastPayment()->id}/void"), ['reason' => 'Wrong amount.'])
            ->assertSessionHasNoErrors();

        $this->pay(['Tuition · Q1' => 1_000_00], ['or_number' => 'A-1001'])->assertSessionHasErrors('or_number');
    }

    public function test_paid_by_offers_cash_and_the_payment_methods_whichever_way_the_school_takes_payment(): void
    {
        // The school is on the Academe Portal page; its own methods are still the cashier's.
        $this->assertSame('academe_portal', $this->school->fresh()->payment_mode->value);
        $bdo = $this->method('BDO Savings', 'Bank Transfer');
        $gcash = $this->method('GCash', 'E-Wallet');
        $this->method('No category yet', null);

        $paidBy = $this->actingAs($this->cashier)->get($this->school->url("payments/collect/{$this->juan->id}"))->inertiaProps('paidBy');

        $this->assertSame(['cash', (string) $bdo->id, (string) $gcash->id], array_column($paidBy, 'value'));
        $this->assertSame(['Cash', 'BDO Savings (Bank Transfer)', 'GCash (E-Wallet)'], array_column($paidBy, 'label'));
    }

    public function test_a_payment_method_needs_a_reference_and_the_date_cannot_be_in_the_future(): void
    {
        $gcash = $this->method('GCash', 'E-Wallet');

        $this->pay(['Tuition · Q1' => 1_000_00], ['paid_by' => (string) $gcash->id])
            ->assertSessionHasErrors(['reference_number' => 'Type the reference number for GCash: the transaction reference, or the check number.']);

        $this->pay(['Tuition · Q1' => 1_000_00], ['paid_on' => today()->addDay()->toDateString()])
            ->assertSessionHasErrors(['paid_on' => 'The payment date cannot be in the future.']);

        // Another school's method, or one with no category, is not on offer.
        $theirs = $this->method('Theirs', 'E-Wallet', School::factory()->create(['subdomain' => 'other']));
        foreach ([$theirs, $this->method('No category yet', null)] as $refused) {
            $this->pay(['Tuition · Q1' => 1_000_00], ['paid_by' => (string) $refused->id, 'reference_number' => 'X'])
                ->assertSessionHasErrors('paid_by');
        }

        $this->pay(['Tuition · Q1' => 1_000_00], [
            'paid_by' => (string) $gcash->id,
            'reference_number' => ' 7012 345 678 ',
            'paid_on' => today()->subDays(3)->toDateString(),
        ])->assertSessionHasNoErrors();

        $payment = $this->lastPayment();
        $this->assertSame('7012 345 678', $payment->reference_number);
        $this->assertSame(today()->subDays(3)->toDateString(), $payment->paid_on->toDateString());
        $this->assertTrue($gcash->is($payment->method));
        $this->assertSame('GCash', $payment->paidBy());
        $this->assertSame('E-Wallet', $payment->category_name);
    }

    public function test_voiding_gives_back_what_was_paid_keeps_the_payment_and_emails_the_family(): void
    {
        $this->pay(['Books · Due at enrollment' => 3_000_00])->assertSessionHasNoErrors();
        $payment = $this->lastPayment();
        $voidUrl = $this->school->url("payments/{$payment->id}/void");

        $this->actingAs($this->cashier)->post($voidUrl, ['reason' => 'Mistake.'])->assertForbidden();

        $admin = $this->admin($this->school);
        $this->actingAs($admin)->post($voidUrl, ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($admin)->post($voidUrl, ['reason' => 'Typed the wrong student.'])->assertSessionHasNoErrors();

        $payment->refresh();
        $this->assertNotNull($payment->voided_at);
        $this->assertTrue($admin->is($payment->voidedBy));
        $this->assertSame('Typed the wrong student.', $payment->void_reason);
        $this->assertSame(0, $this->paid('Books · Due at enrollment'));
        Mail::assertSent(PaymentVoided::class, fn (PaymentVoided $mail) => $mail->hasTo('maria.santos@example.com'));
        $this->assertStringContainsString('Typed the wrong student.', (new PaymentVoided($payment))->render());

        $this->actingAs($admin)->post($voidUrl, ['reason' => 'Again.'])
            ->assertSessionHasErrors(['reason' => "Invoice no. {$payment->or_number} has already been voided."]);

        $shown = $this->actingAs($admin)->get($this->school->url("payments/collect/{$this->juan->id}"))->inertiaProps('payments');
        $this->assertSame('Typed the wrong student.', $shown[0]['voided']['reason']);
        $this->assertNull($shown[0]['voidUrl']);
    }

    public function test_an_enrollment_with_a_payment_cannot_be_cancelled_until_the_payment_is_voided(): void
    {
        $this->pay(['Books · Due at enrollment' => 3_000_00])->assertSessionHasNoErrors();
        $payment = $this->lastPayment();
        $cancelUrl = $this->school->url("students/{$this->juan->id}/years/{$this->record->id}/cancel");

        $this->actingAs($this->registrar)->post($cancelUrl, ['reason' => 'Wrong section.'])->assertSessionHasErrors();
        $this->assertSame(StudentStatus::Enrolled, $this->fresh($this->record)->status);

        $this->actingAs($this->admin($this->school))->post($this->school->url("payments/{$payment->id}/void"), ['reason' => 'Refunded.']);
        $this->actingAs($this->registrar)->post($cancelUrl, ['reason' => 'Wrong section.'])->assertSessionHasNoErrors();

        $this->assertSame(StudentStatus::PendingEnrollment, $this->fresh($this->record)->status);
        // The voided payment still reads as what it paid for.
        $this->assertSame(['Books · Due at enrollment'], $payment->fresh()->lines->pluck('label')->all());
    }

    public function test_an_earlier_years_balance_is_owed_first_and_carries_its_year(): void
    {
        $this->within($this->school, function () {
            $earlier = SchoolYear::factory()->create([
                'school_id' => $this->school->id,
                'name' => '2025-2026',
                'starts_on' => '2025-06-01',
                'ends_on' => '2026-03-31',
                'status' => SchoolYearStatus::Closed,
            ]);
            $old = StudentYear::factory()->create([
                'school_id' => $this->school->id,
                'student_id' => $this->juan->id,
                'school_year_id' => $earlier->id,
                'grade_level_id' => $this->record->grade_level_id,
                'status' => StudentStatus::Enrolled,
            ]);
            $charge = $old->charges()->create([
                'school_id' => $this->school->id, 'fee_item_id' => $this->record->charges()->value('fee_item_id'),
                'name' => 'Tuition', 'price_centavos' => 2_500_00,
                'paid_upon_enrollment' => false,
            ]);
            $charge->installments()->create([
                'school_id' => $this->school->id, 'name' => 'Q4', 'due_on' => '2026-03-15', 'position' => 4,
                'amount_centavos' => 2_500_00, 'paid_centavos' => 0,
            ]);
        });

        $page = $this->actingAs($this->cashier)->get($this->school->url("payments/collect/{$this->juan->id}"))->inertiaProps();
        $items = $page['items'];

        $this->assertSame('Tuition · Q4 (2025-2026)', $items[0]['label']);
        $this->assertTrue($items[0]['overdue']);
        $this->assertStringNotContainsString('(', $items[1]['label']);

        // The earlier year comes first in the plans, its fee item carrying the year.
        $earlierTuition = $page['plans'][0]['terms'][0]['items'][0];
        $this->assertSame('Tuition (2025-2026)', $earlierTuition['feeItem']);
        $thisTuition = collect($page['plans'][1]['terms'])->flatMap(fn (array $term) => $term['items'])->firstWhere('feeItem', 'Tuition');
        $this->assertNotNull($thisTuition);

        // Each year's charge is its own fee item, so last year's Tuition never groups with this year's.
        $this->assertNotSame($earlierTuition['feeItemId'], $thisTuition['feeItemId']);
    }

    public function test_the_payments_list_totals_each_category_and_leaves_voided_payments_out(): void
    {
        $admin = $this->admin($this->school);
        $this->pay(['Tuition · Q1' => 1_000_00], ['or_number' => '1'])->assertSessionHasNoErrors();
        $this->pay(['Tuition · Q1' => 2_000_00], ['or_number' => '2', 'paid_by' => (string) $this->method('GCash', 'E-Wallet')->id, 'reference_number' => 'G1'], $admin)
            ->assertSessionHasNoErrors();
        $this->pay(['Tuition · Q1' => 500_00], ['or_number' => '3'])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post($this->school->url("payments/{$this->lastPayment()->id}/void"), ['reason' => 'Duplicate.']);
        $this->pay(['Tuition · Q2' => 700_00], ['or_number' => '4', 'paid_on' => today()->subDay()->toDateString()])->assertSessionHasNoErrors();

        $page = $this->actingAs($this->cashier)->get($this->school->url('payments'))->assertOk()->inertiaProps();

        $this->assertSame(['1', '2', '3'], array_column($page['payments'], 'orNumber'));
        $this->assertNotNull($page['payments'][2]['voided']);
        $this->assertSame(3_000_00, $page['totals']['overall']);
        $this->assertSame(
            [['name' => 'Cash', 'count' => 1, 'amount' => 1_000_00], ['name' => 'E-Wallet', 'count' => 1, 'amount' => 2_000_00]],
            $page['totals']['byCategory'],
        );

        $mine = $this->get($this->school->url("payments?recorded_by={$this->cashier->id}&from=".today()->subDay()->toDateString()))->inertiaProps();
        $this->assertSame(['4', '1', '3'], array_column($mine['payments'], 'orNumber'));
        $this->assertSame(1_700_00, $mine['totals']['overall']);

        $this->actingAs($this->staffWith($this->school, 'Teacher'))->get($this->school->url('payments'))->assertRedirect($this->school->url());
    }

    public function test_a_discount_cannot_change_a_fee_already_paid_towards_until_the_payment_is_voided(): void
    {
        $scholar = $this->discountType('Scholar', DiscountKind::Percentage, 5000, ['Tuition']);
        $booksOff = $this->discountType('Books discount', DiscountKind::Fixed, 500_00, ['Books']);
        $this->school->forceFill(['allows_multiple_discounts' => true])->save();
        $officer = $this->enrollerWithDiscounts();
        $give = fn (DiscountType $type) => $this->actingAs($officer)->post(
            $this->school->url("students/{$this->juan->id}/years/{$this->record->id}/discounts"),
            ['discount_type_id' => $type->id],
        );

        $this->pay(['Tuition · Q1' => 1_000_00])->assertSessionHasNoErrors();

        $give($scholar)->assertSessionHasErrors([
            'fees' => 'Tuition has already been paid towards, so a discount cannot change it now. Void that payment first if the discount must change.',
        ]);
        $this->assertSame(0, $this->within($this->school, fn () => $this->record->activeDiscounts()->count()));
        $this->assertSame(20_000_00, $this->owed($this->record)['Tuition']);

        // Books has nothing paid on it, so its discount still works.
        $give($booksOff)->assertSessionHasNoErrors();
        $this->assertSame(2_500_00, $this->owed($this->record)['Books']);

        $this->actingAs($this->admin($this->school))
            ->post($this->school->url("payments/{$this->lastPayment()->id}/void"), ['reason' => 'Scholarship came through first.']);
        $give($scholar)->assertSessionHasNoErrors();
        $this->assertSame(10_000_00, $this->owed($this->record)['Tuition']);
    }

    public function test_removing_a_discount_type_leaves_it_on_students_who_have_paid_on_what_it_lowers(): void
    {
        $scholar = $this->discountType('Scholar', DiscountKind::Percentage, 5000, ['Tuition']);
        [$pedro, $pedroYear] = $this->approvedStudent('Pedro', email: 'pedro.parent@example.com');
        $this->enroll($this->registrar, $pedro, $pedroYear)->assertSessionHasNoErrors();
        $officer = $this->enrollerWithDiscounts();

        foreach ([[$this->juan, $this->record], [$pedro, $pedroYear]] as [$student, $year]) {
            $this->actingAs($officer)
                ->post($this->school->url("students/{$student->id}/years/{$year->id}/discounts"), ['discount_type_id' => $scholar->id])
                ->assertSessionHasNoErrors();
        }

        $this->pay(['Tuition · Q1' => 2_500_00])->assertSessionHasNoErrors();

        $this->actingAs($this->admin($this->school))
            ->post($this->school->url('fees/discounts'), ['discounts' => []])
            ->assertSessionHasNoErrors();

        $this->assertSame(10_000_00, $this->owed($this->record)['Tuition']);
        $this->assertSame(1, $this->within($this->school, fn () => $this->record->activeDiscounts()->count()));
        $this->assertSame(20_000_00, $this->owed($pedroYear)['Tuition']);
        $this->assertSame(0, $this->within($this->school, fn () => $pedroYear->activeDiscounts()->count()));

        $this->assertNotNull($scholar->fresh()->hidden_at);
        $this->assertSame(0, $this->within($this->school, fn () => $this->school->discountTypes()->count()));
    }
}
