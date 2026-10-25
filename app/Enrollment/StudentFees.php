<?php

namespace App\Enrollment;

use App\Fees\ApplyDiscounts;
use App\Fees\SplitEvenly;
use App\Models\FeeScheduleItem;
use App\Models\PaymentPlan;
use App\Models\PlanPayment;
use App\Models\StudentCharge;
use App\Models\StudentDiscount;
use App\Models\StudentYear;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Writes what an enrolled student owes, and keeps it right as discounts
 * come and go.
 *
 * At enrollment: one charge for every row of the grade level's price list
 * priced on the student's plan (one size of anything that comes in sizes),
 * at that plan's price. Each charge gets its installments: a row marked pay
 * upon enrollment is due in full on the day; anything else is shared evenly
 * across all of the plan's payments, odd centavos first. Settled on SV-028:
 * the same split the admission form shows a family.
 *
 * Discounts are worked out by ApplyDiscounts and nowhere else. What each
 * discount took off each charge is written down, so what a charge still
 * owes is always its price less those amounts, and its installments always
 * add up to exactly that.
 *
 * Every method here expects the caller's transaction and lock.
 */
class StudentFees
{
    public const ERROR_KEY = 'fees';

    public function __construct(
        private readonly ApplyDiscounts $discounts,
        private readonly SplitEvenly $split,
        private readonly EnrollmentChoices $choices,
    ) {}

    /**
     * The charges and installments for a student just enrolled, with the
     * discounts they were given taken off.
     *
     * @param  array<int, int>  $sizes  the size picked for each thing that comes in sizes: option id by fee item id
     *
     * @throws ValidationException when one of the plan's payments has lost its due date
     */
    public function charge(StudentYear $record, PaymentPlan $plan, array $sizes, CarbonInterface $enrolledOn): void
    {
        $payments = $this->datedPayments($record, $plan);

        foreach ($this->choices->rows($record) as $row) {
            $price = $this->choices->priceOn($row, $plan->id);

            if ($price === null || ! $this->isPicked($row, $sizes)) {
                continue;
            }

            $charge = $record->charges()->create([
                'school_id' => $record->school_id,
                'fee_item_id' => $row->fee_item_id,
                'fee_item_option_id' => $row->fee_item_option_id,
                'name' => $row->feeItem->name,
                'option_name' => $row->feeItemOption?->name,
                'price_centavos' => $price,
                'paid_upon_enrollment' => $row->paid_upon_enrollment,
            ]);

            $this->createInstallments($charge, $payments, $enrolledOn);
        }

        $this->workOut($record);
    }

    /**
     * Every discount the student holds worked out afresh, in the school's
     * order, and the installments shared out again. Used whenever a
     * discount is given, and when one is removed and staff ask for the
     * others to be worked out again.
     *
     * @throws ValidationException when a charge whose amount would change has been paid towards
     */
    public function workOut(StudentYear $record): void
    {
        $held = $record->activeDiscounts()->with('discountType.feeItems')->get()
            ->filter(fn (StudentDiscount $discount) => $discount->discountType !== null);

        $byType = $held->keyBy('discount_type_id');

        foreach ($record->charges()->with('discountAmounts')->get() as $charge) {
            $result = $this->discounts->forFeeItem(
                $charge->fee_item_id,
                $charge->price_centavos,
                $held->map(fn (StudentDiscount $discount) => $discount->discountType),
            );

            // Only the held discounts' amounts are rewritten. A removed one keeps the record of what it took.
            $charge->discountAmounts()->whereIn('student_discount_id', $held->modelKeys())->delete();

            foreach ($result['applied'] as $applied) {
                if ($applied['amount'] > 0) {
                    $charge->discountAmounts()->create([
                        'school_id' => $charge->school_id,
                        'student_discount_id' => $byType[$applied['discount_type_id']]->id,
                        'amount_centavos' => $applied['amount'],
                    ]);
                }
            }

            $this->shareOut($charge, $result['net']);
        }
    }

    /**
     * After a discount is removed with the others kept as they are: each
     * charge gives back only what the removed one took, and its
     * installments are shared out again.
     *
     * @throws ValidationException when a charge whose amount would change has been paid towards
     */
    public function giveBack(StudentYear $record): void
    {
        $held = $record->activeDiscounts()->pluck('id');

        foreach ($record->charges()->with('discountAmounts')->get() as $charge) {
            $off = $charge->discountAmounts->whereIn('student_discount_id', $held)->sum('amount_centavos');

            $this->shareOut($charge, max(0, $charge->price_centavos - $off));
        }
    }

    /**
     * Whether a row is one this student is charged for: anything without
     * sizes, or the size picked for it.
     *
     * @param  array<int, int>  $sizes
     */
    private function isPicked(FeeScheduleItem $row, array $sizes): bool
    {
        return $row->fee_item_option_id === null
            || (int) ($sizes[$row->fee_item_id] ?? 0) === (int) $row->fee_item_option_id;
    }

    /**
     * The plan's payments with their due dates this year, in order.
     *
     * @return Collection<int, array{payment: PlanPayment, dueOn: string}>
     *
     * @throws ValidationException
     */
    private function datedPayments(StudentYear $record, PaymentPlan $plan): Collection
    {
        $dueDates = $record->schoolYear->planPayments()
            ->whereIn('plan_payment_id', $plan->payments->modelKeys())
            ->get()
            ->mapWithKeys(fn ($row) => [$row->plan_payment_id => $row->due_on->toDateString()]);

        // Offered plans are complete, so this only trips on a date cleared while the screen was open.
        if ($plan->payments->isEmpty() || $plan->payments->contains(fn (PlanPayment $payment) => ! $dueDates->has($payment->id))) {
            throw ValidationException::withMessages([
                'payment_plan_id' => "{$plan->name} is missing a due date for this school year. Fill it in on the due dates screen, then enroll again.",
            ]);
        }

        return $plan->payments->map(fn (PlanPayment $payment) => [
            'payment' => $payment,
            'dueOn' => $dueDates[$payment->id],
        ]);
    }

    /**
     * A charge's installments, with nothing in them yet: shareOut fills
     * them in once the discounts are known.
     *
     * @param  Collection<int, array{payment: PlanPayment, dueOn: string}>  $payments
     */
    private function createInstallments(StudentCharge $charge, Collection $payments, CarbonInterface $enrolledOn): void
    {
        if ($charge->paid_upon_enrollment) {
            $charge->installments()->create([
                'school_id' => $charge->school_id,
                'plan_payment_id' => null,
                'name' => 'Due at enrollment',
                'due_on' => $enrolledOn->toDateString(),
                'position' => 0,
                'amount_centavos' => 0,
            ]);

            return;
        }

        foreach ($payments->values() as $position => $dated) {
            $charge->installments()->create([
                'school_id' => $charge->school_id,
                'plan_payment_id' => $dated['payment']->id,
                'name' => $dated['payment']->name,
                'due_on' => $dated['dueOn'],
                'position' => $position + 1,
                'amount_centavos' => 0,
            ]);
        }
    }

    /**
     * What a charge still owes, shared across its installments to the
     * centavo.
     *
     * Refused once anything has been paid towards the charge: a payment is
     * never rewritten. Nothing records payments yet, so this cannot trip
     * today; when payments arrive, only the unpaid part should be shared.
     *
     * @throws ValidationException
     */
    private function shareOut(StudentCharge $charge, int $owed): void
    {
        $installments = $charge->installments()->get();
        $shares = $this->split->shares($owed, $installments->count());

        if ($installments->pluck('amount_centavos')->all() === $shares) {
            return;
        }

        if ($installments->sum('paid_centavos') > 0) {
            throw ValidationException::withMessages([
                self::ERROR_KEY => "A payment has already been made towards {$charge->label()}, so its amount cannot change here.",
            ]);
        }

        foreach ($installments->values() as $at => $installment) {
            $installment->update(['amount_centavos' => $shares[$at]]);
        }
    }
}
