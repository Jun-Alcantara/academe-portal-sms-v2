<?php

namespace App\Enrollment;

use App\Enums\StudentStatus;
use App\Fees\ExtraChargeRows;
use App\Models\DiscountType;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentCharge;
use App\Models\StudentDiscount;
use App\Models\StudentInstallment;
use App\Models\StudentStatusChange;
use App\Models\StudentYear;
use Illuminate\Support\Collection;

/**
 * What the student's page shows of each yearly record: where they stand,
 * what they owe and when, the discounts they hold, and the history.
 *
 * Amounts go out in centavos; the screen turns them into pesos. Totals are
 * added up here from the rows, never read from a stored total.
 */
class StudentPage
{
    public function __construct(private readonly ExtraChargeRows $extraRows) {}

    /**
     * Every yearly record of the student, newest school year first.
     *
     * @param  bool  $canAddCharges  whether the person looking may manage extra charges, on their own page
     * @return list<array<string, mixed>>
     */
    public function years(School $school, Student $student, bool $canGiveDiscounts, bool $canAddCharges = false): array
    {
        $records = $student->years()
            ->with([
                'schoolYear', 'gradeLevel', 'section.adviser', 'paymentPlan',
                'charges.installments', 'charges.discountAmounts',
                'charges.addedBy', 'charges.removedBy', 'charges.bulkCharge',
                'discounts.discountType.feeItems', 'discounts.givenBy', 'discounts.removedBy',
                'statusChanges.changedBy',
            ])
            ->get()
            ->sortByDesc(fn (StudentYear $record) => $record->schoolYear->starts_on)
            ->values();

        $types = $canGiveDiscounts ? $school->discountTypes()->get() : collect();

        return $records
            ->map(fn (StudentYear $record) => $this->year($school, $student, $record, $canGiveDiscounts, $canAddCharges, $types))
            ->all();
    }

    /**
     * @param  Collection<int, DiscountType>  $types
     * @return array<string, mixed>
     */
    private function year(School $school, Student $student, StudentYear $record, bool $canGiveDiscounts, bool $canAddCharges, Collection $types): array
    {
        $open = $record->schoolYear->allowsChanges();
        // Extras are listed apart, newest first; the record they belong to is already in hand.
        $extras = $record->charges->where('is_extra', true)
            ->each(fn (StudentCharge $charge) => $charge->setRelation('studentYear', $record))
            ->sortByDesc('id');
        $enrolled = $record->status === StudentStatus::Enrolled;
        $route = ['student' => $student, 'year' => $record];
        $held = $record->discounts->whereNull('removed_at');

        return [
            'id' => $record->id,
            'schoolYear' => $record->schoolYear->name,
            'gradeLevel' => $record->gradeLevel->name,
            'section' => $record->section?->name,
            'adviser' => $record->section?->adviser?->name,
            'plan' => $record->paymentPlan?->name,
            'status' => $record->status->label(),
            'statusTone' => $record->status->tone(),
            'isEnrolled' => $enrolled,
            'paymentStatus' => $enrolled ? $this->paymentStatus($record->charges) : null,
            'enrollUrl' => $open && ! $enrolled ? route('school.students.enroll', $route) : null,
            'cancelUrl' => $open && $enrolled ? route('school.students.cancel', $route) : null,
            'charges' => $record->charges->where('is_extra', false)->map(fn (StudentCharge $charge) => $this->charge($charge, $record->discounts))->values(),
            'payments' => $this->payments($record->charges->reject(fn (StudentCharge $charge) => $charge->isRemoved())),
            'extraCharges' => $this->extraRows->rows($extras),
            'chargesUrl' => $canAddCharges ? route('school.payments.charges.show', $student) : null,
            'discounts' => $record->discounts
                ->map(fn (StudentDiscount $discount) => $this->discount($discount, $record, $open && $enrolled && $canGiveDiscounts))
                ->values(),
            'discountChoices' => $open && $enrolled && ($held->isEmpty() || $school->allows_multiple_discounts)
                ? $types->whereNotIn('id', $held->pluck('discount_type_id'))
                    ->map(fn (DiscountType $type) => [
                        'id' => $type->id,
                        'name' => $type->name,
                        'kind' => $type->kind->value,
                        'amount' => $type->amount,
                    ])
                    ->values()
                : [],
            'giveDiscountUrl' => route('school.students.discounts.store', $route),
            'history' => $record->statusChanges->map(fn (StudentStatusChange $change) => $this->historyItem($change))->values(),
        ];
    }

    /**
     * Worked out from what is owed and what has been paid, never set by
     * hand: the installments carry what the cashier's payments put on them.
     *
     * @param  Collection<int, StudentCharge>  $charges
     */
    private function paymentStatus(Collection $charges): string
    {
        $installments = $charges->flatMap->installments;
        $owed = $installments->sum('amount_centavos');
        $paid = $installments->sum('paid_centavos');

        return match (true) {
            $paid >= $owed => 'Fully paid',
            $paid > 0 => 'Partially paid',
            default => 'Unpaid',
        };
    }

    /**
     * @param  Collection<int, StudentDiscount>  $discounts
     * @return array<string, mixed>
     */
    private function charge(StudentCharge $charge, Collection $discounts): array
    {
        $names = $discounts->keyBy('id');
        $held = $charge->discountAmounts->filter(fn ($amount) => $names->get($amount->student_discount_id)?->removed_at === null);

        return [
            'id' => $charge->id,
            'label' => $charge->label(),
            'price' => $charge->price_centavos,
            'discounts' => $held
                ->map(fn ($amount) => ['name' => $names[$amount->student_discount_id]->name, 'amount' => $amount->amount_centavos])
                ->values(),
            'owed' => $charge->installments->sum('amount_centavos'),
            'dueAtEnrollment' => $charge->paid_upon_enrollment,
        ];
    }

    /**
     * The installments of every charge gathered into the payments a family
     * makes: everything due at enrollment, then each of the plan's payments,
     * then the extra charges as one, with what has been paid on each and
     * whether it is overdue.
     *
     * Extra charges each have a due date of their own, so their group takes
     * the earliest of those still owed: the one that matters next.
     *
     * @param  Collection<int, StudentCharge>  $charges
     * @return list<array{key: int, name: string, dueOn: string, amount: int, paid: int, overdue: bool}>
     */
    private function payments(Collection $charges): array
    {
        return $charges->flatMap->installments
            ->groupBy('position')
            ->sortKeys()
            ->map(function (Collection $installments, int $position) {
                $extras = $position === StudentInstallment::EXTRA_POSITION;
                $owing = $installments->filter(fn (StudentInstallment $item) => $item->paid_centavos < $item->amount_centavos);

                /* @var StudentInstallment $first */
                $first = $extras ? ($owing->isEmpty() ? $installments : $owing)->sortBy('due_on')->first() : $installments->first();

                $amount = $installments->sum('amount_centavos');
                $paid = $installments->sum('paid_centavos');

                return [
                    'key' => $position,
                    'name' => $extras ? 'Extra charges' : $first->name,
                    'dueOn' => $first->due_on->format('M j, Y'),
                    'amount' => $amount,
                    'paid' => $paid,
                    'overdue' => $paid < $amount && $first->due_on->lt(today()),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function discount(StudentDiscount $discount, StudentYear $record, bool $canRemove): array
    {
        return [
            'id' => $discount->id,
            'name' => $discount->name,
            'givenBy' => $discount->givenBy?->name ?? 'A former staff member',
            'givenOn' => $discount->given_at->format('M j, Y'),
            'removedBy' => $discount->isRemoved() ? ($discount->removedBy?->name ?? 'The school') : null,
            'removedOn' => $discount->removed_at?->format('M j, Y'),
            'removeUrl' => $canRemove && ! $discount->isRemoved()
                ? route('school.students.discounts.remove', ['student' => $record->student_id, 'year' => $record, 'discount' => $discount])
                : null,
        ];
    }

    /**
     * @return array{id: int, title: string, actor: string, at: string, body: string|null}
     */
    private function historyItem(StudentStatusChange $change): array
    {
        $body = collect([$change->note, $change->reason === null ? null : "Reason: {$change->reason}"])->filter()->join('. ');

        return [
            'id' => $change->id,
            'title' => $change->to_status->label(),
            'actor' => $change->changedBy?->name ?? 'A former staff member',
            'at' => $change->changed_at->format('M j, Y \a\t g:i A'),
            'body' => $body === '' ? null : $body,
        ];
    }
}
