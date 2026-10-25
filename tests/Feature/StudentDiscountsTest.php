<?php

namespace Tests\Feature;

use App\Enums\DiscountKind;
use App\Models\Student;
use App\Models\StudentDiscount;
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
 * Discounts given to a student: at enrollment, and added or removed after.
 *
 * The arithmetic is ApplyDiscounts', pinned down in its own unit test. What
 * is checked here is that the student's fees follow it, that nothing but
 * the school's own discount types can be given, and that giving one needs
 * Give discounts as well as Enroll students (settled on SV-028).
 *
 * Grade 7 on Quarterly: Tuition ₱20,000 over four payments, Books ₱3,000
 * due at enrollment.
 */
class StudentDiscountsTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpEnrollment, SetsUpSchools;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_discounts_picked_at_enrollment_come_off_only_the_fee_items_they_name(): void
    {
        [$student, $record] = $this->approvedStudent();
        $scholar = $this->discountType('Scholar', DiscountKind::Percentage, 50_00);
        $officer = $this->enrollerWithDiscounts();

        $this->actingAs($officer)
            ->get($this->school->url("students/{$student->id}/years/{$record->id}/enroll"))
            ->assertInertia(fn ($page) => $page->where('discounts.0.name', 'Scholar')->where('canGiveDiscounts', true));

        $this->enroll($officer, $student, $record, ['discount_type_ids' => [$scholar->id]])->assertSessionHasNoErrors();

        $this->assertSame(['Books' => 3_000_00, 'Tuition' => 10_000_00], $this->owed($record));
        $this->assertSame(
            [2_500_00, 2_500_00, 2_500_00, 2_500_00],
            $this->fresh($record)->charges->firstWhere('name', 'Tuition')->installments->pluck('amount_centavos')->all(),
        );
    }

    public function test_only_the_schools_own_discount_types_can_be_given(): void
    {
        [$student, $record] = $this->approvedStudent();
        $officer = $this->enrollerWithDiscounts();

        $this->enroll($officer, $student, $record, ['discount_type_ids' => [9999]])
            ->assertSessionHasErrors('discount_type_ids.0');

        $this->assertCount(0, $this->fresh($record)->charges);
    }

    public function test_the_decisions_documents_worked_example_leaves_7500_on_tuition(): void
    {
        [$student, $record] = $this->approvedStudent();
        $this->within($this->school, fn () => $this->school->forceFill(['allows_multiple_discounts' => true])->save());
        $employee = $this->discountType('Employee', DiscountKind::Fixed, 5_000_00);
        $scholar = $this->discountType('Scholar', DiscountKind::Percentage, 50_00);

        // Handed over in the other order: the school's order decides.
        $this->enroll($this->enrollerWithDiscounts(), $student, $record, ['discount_type_ids' => [$scholar->id, $employee->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame(7_500_00, $this->owed($record)['Tuition']);
        $this->assertSame(3_000_00, $this->owed($record)['Books']);
    }

    public function test_discounts_never_take_a_fee_item_below_zero(): void
    {
        [$student, $record] = $this->approvedStudent();
        $big = $this->discountType('Full scholar', DiscountKind::Fixed, 25_000_00);

        $this->enroll($this->enrollerWithDiscounts(), $student, $record, ['discount_type_ids' => [$big->id]]);

        $tuition = $this->fresh($record)->charges->firstWhere('name', 'Tuition');

        $this->assertSame([0, 0, 0, 0], $tuition->installments->pluck('amount_centavos')->all());
        $this->assertSame(20_000_00, $tuition->discountAmounts()->sole()->amount_centavos);
    }

    public function test_a_school_allowing_one_discount_cannot_give_a_student_a_second(): void
    {
        [$student, $record] = $this->approvedStudent();
        $employee = $this->discountType('Employee', DiscountKind::Fixed, 5_000_00);
        $scholar = $this->discountType('Scholar', DiscountKind::Percentage, 50_00);
        $officer = $this->enrollerWithDiscounts();

        $this->enroll($officer, $student, $record, ['discount_type_ids' => [$employee->id, $scholar->id]])
            ->assertSessionHasErrors('discount_type_ids');

        $this->enroll($officer, $student, $record, ['discount_type_ids' => [$employee->id]])->assertSessionHasNoErrors();

        $this->give($officer, $student, $record, $scholar->id)->assertSessionHasErrors('discount_type_id');

        $this->assertSame(1, $this->within($this->school, fn () => $record->activeDiscounts()->count()));

        $this->actingAs($officer)
            ->get($this->school->url("students/{$student->id}"))
            ->assertInertia(fn ($page) => $page->has('years.0.discountChoices', 0));
    }

    public function test_a_discount_added_after_enrollment_is_taken_off_and_removing_it_gives_back_exactly_that(): void
    {
        [$student, $record] = $this->approvedStudent();
        $scholar = $this->discountType('Scholar', DiscountKind::Percentage, 50_00);
        $officer = $this->enrollerWithDiscounts();
        $this->enroll($officer, $student, $record);

        // Back on the Fees tab, where discounts are given.
        $this->give($officer, $student, $record, $scholar->id)
            ->assertSessionHasNoErrors()
            ->assertRedirect($this->school->url("students/{$student->id}?tab=fees"));
        $this->assertSame(10_000_00, $this->owed($record)['Tuition']);

        $given = $this->within($this->school, fn () => $record->activeDiscounts()->sole());
        $this->remove($officer, $student, $record, $given)->assertSessionHasNoErrors();

        $this->assertSame(20_000_00, $this->owed($record)['Tuition']);
        $this->assertSame(
            [5_000_00, 5_000_00, 5_000_00, 5_000_00],
            $this->fresh($record)->charges->firstWhere('name', 'Tuition')->installments->pluck('amount_centavos')->all(),
        );

        // Removed, not deleted: who gave it and who took it away both stay.
        $given = $this->within($this->school, fn () => $given->fresh());
        $this->assertSame($officer->id, $given->removed_by);
        $this->assertSame(10_000_00, $given->amounts()->sole()->amount_centavos);
    }

    public function test_removing_one_of_two_discounts_lets_staff_keep_the_other_or_work_it_out_again(): void
    {
        [$student, $record] = $this->approvedStudent();
        $this->within($this->school, fn () => $this->school->forceFill(['allows_multiple_discounts' => true])->save());
        $employee = $this->discountType('Employee', DiscountKind::Fixed, 5_000_00);
        $scholar = $this->discountType('Scholar', DiscountKind::Percentage, 50_00);
        $officer = $this->enrollerWithDiscounts();

        $this->enroll($officer, $student, $record, ['discount_type_ids' => [$employee->id, $scholar->id]]);
        $held = $this->within($this->school, fn () => $record->activeDiscounts()->get()->keyBy('name'));

        $this->actingAs($officer)
            ->get($this->school->url("students/{$student->id}"))
            ->assertInertia(fn ($page) => $page->where('years.0.discounts.0.sharesItems', true));

        // Kept as it is: Scholar still takes ₱7,500, Employee gives back its ₱5,000.
        $this->remove($officer, $student, $record, $held['Employee'], workOthersOut: false)->assertSessionHasNoErrors();
        $this->assertSame(12_500_00, $this->owed($record)['Tuition']);

        // Given back and removed again, worked out afresh: Scholar alone is half of ₱20,000.
        $this->give($officer, $student, $record, $employee->id)->assertSessionHasNoErrors();
        $this->assertSame(7_500_00, $this->owed($record)['Tuition']);

        $employeeAgain = $this->within($this->school, fn () => $record->activeDiscounts()->where('name', 'Employee')->sole());
        $this->remove($officer, $student, $record, $employeeAgain, workOthersOut: true)->assertSessionHasNoErrors();
        $this->assertSame(10_000_00, $this->owed($record)['Tuition']);
    }

    public function test_giving_or_removing_a_discount_needs_give_discounts_as_well_as_enroll_students(): void
    {
        [$student, $record] = $this->approvedStudent();
        $scholar = $this->discountType('Scholar', DiscountKind::Percentage, 50_00);

        // The Registrar can enroll, but has no Give discounts.
        $this->actingAs($this->registrar)
            ->get($this->school->url("students/{$student->id}/years/{$record->id}/enroll"))
            ->assertInertia(fn ($page) => $page->has('discounts', 0)->where('canGiveDiscounts', false));

        $this->enroll($this->registrar, $student, $record, ['discount_type_ids' => [$scholar->id]])->assertForbidden();
        $this->assertCount(0, $this->fresh($record)->charges);

        $this->enroll($this->registrar, $student, $record)->assertSessionHasNoErrors();
        $this->give($this->registrar, $student, $record, $scholar->id)->assertForbidden();

        $officer = $this->enrollerWithDiscounts();
        $this->give($officer, $student, $record, $scholar->id);
        $given = $this->within($this->school, fn () => $record->activeDiscounts()->sole());

        $this->remove($this->registrar, $student, $record, $given)->assertForbidden();
        $this->remove($this->staffWith($this->school, 'Teacher'), $student, $record, $given)->assertForbidden();

        $this->assertSame(10_000_00, $this->owed($record)['Tuition']);
    }

    public function test_removing_a_discount_type_from_the_school_takes_it_off_every_student_who_holds_it(): void
    {
        [$student, $record] = $this->approvedStudent();
        $scholar = $this->discountType('Scholar', DiscountKind::Percentage, 50_00);
        $this->enroll($this->enrollerWithDiscounts(), $student, $record, ['discount_type_ids' => [$scholar->id]]);
        $admin = $this->admin($this->school);

        $this->actingAs($admin)->post($this->school->url('fees/discounts'), ['discounts' => []])->assertSessionHasNoErrors();

        $this->assertSame(20_000_00, $this->owed($record)['Tuition']);

        $kept = $this->within($this->school, fn () => StudentDiscount::query()->sole());
        $this->assertSame('Scholar', $kept->name);
        $this->assertSame($admin->id, $kept->removed_by);
    }

    private function give(User $staff, Student $student, StudentYear $record, int $typeId): TestResponse
    {
        return $this->actingAs($staff)->post(
            $this->school->url("students/{$student->id}/years/{$record->id}/discounts"),
            ['discount_type_id' => $typeId],
        );
    }

    private function remove(User $staff, Student $student, StudentYear $record, StudentDiscount $discount, bool $workOthersOut = true): TestResponse
    {
        return $this->actingAs($staff)->post(
            $this->school->url("students/{$student->id}/years/{$record->id}/discounts/{$discount->id}/remove"),
            ['work_others_out' => $workOthersOut],
        );
    }
}
