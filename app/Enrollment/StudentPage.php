<?php

namespace App\Enrollment;

use App\Enums\StudentStatus;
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
    /**
     * Every yearly record of the student, newest school year first.
     *
     * @return list<array<string, mixed>>
     */
    public function years(School $school, Student $student, bool $canGiveDiscounts): array
    {
        $records = $student->years()
            ->with([
                'schoolYear', 'gradeLevel', 'section.adviser', 'paymentPlan',
                'charges.installments', 'charges.discountAmounts',
                'discounts.discountType.feeItems', 'discounts.givenBy', 'discounts.removedBy',
                'statusChanges.changedBy',
            ])
            ->get()
            ->sortByDesc(fn (StudentYear $record) => $record->schoolYear->starts_on)
            ->values();

        $types = $canGiveDiscounts ? $school->discountTypes()->get() : collect();

        return $records
            ->map(fn (StudentYear $record) => $this->year($school, $student, $record, $canGiveDiscounts, $types))
            ->all();
    }

    /**
     * @param  Collection<int, DiscountType>  $types
     * @return array<string, mixed>
     */
    private function year(School $school, Student $student, StudentYear $record, bool $canGiveDiscounts, Collection $types): array
    {
        $open = $record->schoolYear->allowsChanges();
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
            'charges' => $record->charges->map(fn (StudentCharge $charge) => $this->charge($charge, $record->discounts))->values(),
            'payments' => $this->payments($record->charges),
            'discounts' => $record->discounts
                ->map(fn (StudentDiscount $discount) => $this->discount($discount, $record, $held, $open && $enrolled && $canGiveDiscounts))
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
     * hand. Nothing records payments yet, so every student reads Unpaid
     * until they have something to pay towards.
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
     * makes: everything due at enrollment, then each of the plan's payments.
     *
     * @param  Collection<int, StudentCharge>  $charges
     * @return list<array{key: int, name: string, dueOn: string, amount: int}>
     */
    private function payments(Collection $charges): array
    {
        return $charges->flatMap->installments
            ->groupBy('position')
            ->sortKeys()
            ->map(function (Collection $installments, int $position) {
                /* @var StudentInstallment $first */
                $first = $installments->first();

                return [
                    'key' => $position,
                    'name' => $first->name,
                    'dueOn' => $first->due_on->format('M j, Y'),
                    'amount' => $installments->sum('amount_centavos'),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, StudentDiscount>  $held
     * @return array<string, mixed>
     */
    private function discount(StudentDiscount $discount, StudentYear $record, Collection $held, bool $canRemove): array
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
            'sharesItems' => ! $discount->isRemoved() && $this->sharesItems($discount, $held, $record),
        ];
    }

    /**
     * Whether another discount the student holds comes off one of the same
     * fee items, which is when removing this one can be done two ways.
     *
     * By the fee items each discount names rather than by what it took, so
     * a discount that took nothing because an earlier one left nothing
     * still counts: once the earlier one goes, it would take something.
     *
     * @param  Collection<int, StudentDiscount>  $held
     */
    private function sharesItems(StudentDiscount $discount, Collection $held, StudentYear $record): bool
    {
        $charged = $record->charges->pluck('fee_item_id')->all();
        $items = fn (StudentDiscount $one) => array_intersect($one->discountType?->feeItems->pluck('id')->all() ?? [], $charged);

        $mine = $items($discount);

        return $held->contains(fn (StudentDiscount $other) => $other->id !== $discount->id && array_intersect($items($other), $mine) !== []);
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
