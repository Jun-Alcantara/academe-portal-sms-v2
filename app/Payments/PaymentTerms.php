<?php

namespace App\Payments;

use App\Models\Student;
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
 * on one of the plan's dates. A payment that comes to nothing, its fees all
 * discounted away, is left out.
 */
class PaymentTerms
{
    /**
     * @return list<array{key: string, title: string, terms: list<array{key: string, name: string, atEnrollment: bool, dueOn: string, amount: int, paid: int, overdue: bool}>}>
     */
    public function of(Student $student): array
    {
        return $student->years()
            ->select('student_years.*')
            ->join('school_years', 'school_years.id', '=', 'student_years.school_year_id')
            ->orderBy('school_years.starts_on')
            ->with(['schoolYear', 'paymentPlan', 'charges.installments'])
            ->get()
            ->map(fn (StudentYear $year) => $this->plan($year))
            ->filter(fn (array $plan) => collect($plan['terms'])->contains(fn (array $term) => $term['paid'] < $term['amount']))
            ->values()
            ->all();
    }

    /**
     * @return array{key: string, title: string, terms: list<array<string, mixed>>}
     */
    private function plan(StudentYear $year): array
    {
        return [
            'key' => (string) $year->id,
            'title' => collect([$year->paymentPlan?->name, $year->schoolYear->name])->filter()->join(' · '),
            'terms' => $year->charges->flatMap->installments
                ->groupBy('position')
                ->sortKeys()
                ->map(fn (Collection $installments, int $position) => $this->term($year, $position, $installments))
                ->filter(fn (array $term) => $term['amount'] > 0)
                ->values()
                ->all(),
        ];
    }

    /**
     * @param  Collection<int, StudentInstallment>  $installments
     * @return array{key: string, name: string, atEnrollment: bool, dueOn: string, amount: int, paid: int, overdue: bool}
     */
    private function term(StudentYear $year, int $position, Collection $installments): array
    {
        $first = $installments->first();
        $amount = $installments->sum('amount_centavos');
        $paid = $installments->sum('paid_centavos');

        return [
            'key' => self::key($year->id, $position),
            'name' => $first->name,
            'atEnrollment' => $position === 0,
            'dueOn' => $first->due_on->format('M j, Y'),
            'amount' => $amount,
            'paid' => $paid,
            'overdue' => $paid < $amount && $first->due_on->lt(today()),
        ];
    }

    /** How an installment finds its payment in the plan: the school year and its place in the order. */
    public static function key(int $studentYearId, int $position): string
    {
        return "{$studentYearId}:{$position}";
    }
}
