<?php

namespace App\Payments;

use App\Models\Student;
use App\Models\StudentCharge;
use App\Models\StudentInstallment;
use App\Models\StudentYear;
use Illuminate\Support\Collection;

/**
 * A student's payment plans as the cashier's screen lays them out: each
 * school year with something still owed, earliest first, and every payment
 * of its plan in order, paid ones included so the plan shows whole.
 *
 * Fees the schedule of fees marks as paid upon enrollment come first, as a
 * payment of their own: they are due the day the student is enrolled, not
 * on one of the plan's dates. Extra charges come last, gathered as one
 * group, Extra charges, each keeping its own due date. A payment that comes
 * to nothing, its fees all discounted away or removed, is left out.
 *
 * Each payment also lists every fee item in it, paid ones included, by
 * installment id, so the screen can show what has been settled struck
 * through beside what is not, and turn the same parts round to group them
 * under each fee item.
 */
class PaymentTerms
{
    public function __construct(private readonly OpenItems $openItems) {}

    /**
     * @param  bool  $withSettled  also the years paid in full, for the student's own page
     * @return list<array{key: string, title: string, terms: list<array{key: string, name: string, atEnrollment: bool, dueOn: string, amount: int, paid: int, overdue: bool, items: list<array{id: int, feeItemId: int, feeItem: string, amount: int, paid: int, dueOn: string|null, overdue: bool}>}>}>
     */
    public function of(Student $student, bool $withSettled = false): array
    {
        $latest = $this->openItems->latestYearId($student);

        return $student->years()
            ->select('student_years.*')
            ->join('school_years', 'school_years.id', '=', 'student_years.school_year_id')
            ->orderBy('school_years.starts_on')
            ->with(['schoolYear', 'paymentPlan', 'charges.installments'])
            ->get()
            ->map(fn (StudentYear $year) => $this->plan($year, $latest))
            ->filter(fn (array $plan) => $withSettled || collect($plan['terms'])->contains(fn (array $term) => $term['paid'] < $term['amount']))
            ->values()
            ->all();
    }

    /**
     * @return array{key: string, title: string, terms: list<array<string, mixed>>}
     */
    private function plan(StudentYear $year, ?int $latestYearId): array
    {
        // Naming a fee item reads back up to its school year: hand each one what is already loaded.
        $year->charges->each(function (StudentCharge $charge) use ($year) {
            $charge->setRelation('studentYear', $year);
            $charge->installments->each->setRelation('charge', $charge);
        });

        return [
            'key' => (string) $year->id,
            'title' => collect([$year->paymentPlan?->name, $year->schoolYear->name])->filter()->join(' · '),
            'terms' => $year->charges->flatMap->installments
                ->groupBy('position')
                ->sortKeys()
                ->map(fn (Collection $installments, int $position) => $this->term($year, $position, $installments, $latestYearId))
                ->filter(fn (array $term) => $term['amount'] > 0)
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  Collection<int, StudentInstallment>  $installments
     * @return array{key: string, name: string, atEnrollment: bool, dueOn: string, amount: int, paid: int, overdue: bool, items: list<array{id: int, feeItemId: int, feeItem: string, amount: int, paid: int, dueOn: string|null, overdue: bool}>}
     */
    private function term(StudentYear $year, int $position, Collection $installments, ?int $latestYearId): array
    {
        $extras = $position === StudentInstallment::EXTRA_POSITION;
        $owing = $installments->filter(fn (StudentInstallment $item) => $item->paid_centavos < $item->amount_centavos);
        // Extra charges each have their own date: the group shows the soonest still owed,
        // or once all are paid, the soonest still charged, never a removed one's.
        $due = $extras
            ? $owing->whenEmpty(fn () => $installments->filter(fn (StudentInstallment $item) => $item->amount_centavos > 0))
                ->whenEmpty(fn () => $installments)
                ->sortBy('due_on')->first()->due_on
            : $installments->first()->due_on;
        $amount = $installments->sum('amount_centavos');
        $paid = $installments->sum('paid_centavos');

        return [
            'key' => self::key($year->id, $position),
            'name' => $extras ? 'Extra charges' : $installments->first()->name,
            'atEnrollment' => $position === 0,
            'dueOn' => $due->format('M j, Y'),
            'amount' => $amount,
            'paid' => $paid,
            'overdue' => $owing->contains(fn (StudentInstallment $item) => $item->due_on->lt(today())),
            'items' => $installments
                ->filter(fn (StudentInstallment $item) => $item->amount_centavos > 0)
                ->sortBy(fn (StudentInstallment $item) => $extras ? [$item->due_on, $item->id] : [$item->charge->name, $item->id])
                ->map(fn (StudentInstallment $item) => [
                    'id' => $item->id,
                    'feeItemId' => $item->student_charge_id,
                    'feeItem' => $this->openItems->feeItem($item, $latestYearId),
                    'amount' => $item->amount_centavos,
                    'paid' => $item->paid_centavos,
                    'dueOn' => $extras ? $item->due_on->format('M j, Y') : null,
                    // Each extra charge is late by its own date, not by the group's.
                    'overdue' => $item->paid_centavos < $item->amount_centavos && $item->due_on->lt(today()),
                ])
                ->values()
                ->all(),
        ];
    }

    /** How an installment finds its payment in the plan: the school year and its place in the order. */
    public static function key(int $studentYearId, int $position): string
    {
        return "{$studentYearId}:{$position}";
    }
}
