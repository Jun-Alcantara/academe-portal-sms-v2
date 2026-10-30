<?php

namespace App\Payments;

use App\Models\Student;
use App\Models\StudentInstallment;
use Illuminate\Support\Collection;

/**
 * Everything a student still owes, one installment of one fee item at a
 * time, in plan order: what a payment can go to. Each school year comes in
 * turn, earliest first, with its fees due at enrollment before the plan's
 * payments, the way the cashier's screen lists them and fills them.
 *
 * Every school year counts, closed ones included: a closed year's charges
 * are locked, but they can still be paid. Every status counts too, because
 * a student who left mid-year still owes what was due.
 *
 * The cashier's screen reads it, and recording a payment reads it again,
 * locked, so what is checked is what is there.
 */
class OpenItems
{
    /**
     * @return Collection<int, StudentInstallment>
     */
    public function of(Student $student, bool $lock = false): Collection
    {
        return StudentInstallment::query()
            ->select('student_installments.*')
            ->join('student_charges', 'student_charges.id', '=', 'student_installments.student_charge_id')
            ->join('student_years', 'student_years.id', '=', 'student_charges.student_year_id')
            ->join('school_years', 'school_years.id', '=', 'student_years.school_year_id')
            ->where('student_years.student_id', $student->id)
            ->whereColumn('student_installments.paid_centavos', '<', 'student_installments.amount_centavos')
            ->orderBy('school_years.starts_on')
            ->orderBy('student_installments.position')
            ->orderBy('student_installments.due_on')
            ->orderBy('student_charges.name')
            ->orderBy('student_installments.id')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->with('charge.studentYear.schoolYear')
            ->get();
    }

    /**
     * Each item as the cashier's screen shows it. An item from a school
     * year before the student's latest carries that year in its name.
     *
     * The fee item and the part of it come apart too, and each item names
     * its payment in the plan, so the screen can group the items under their
     * fee item as well as under the plan's payments.
     *
     * @param  Collection<int, StudentInstallment>  $items
     * @return list<array{id: int, label: string, termKey: string, feeItemId: int, feeItem: string, part: string, dueOn: string, overdue: bool, left: int}>
     */
    public function describe(Student $student, Collection $items): array
    {
        $latest = $this->latestYearId($student);
        $today = today();

        return $items->map(fn (StudentInstallment $item) => [
            'id' => $item->id,
            'label' => $this->label($item, $latest),
            'termKey' => PaymentTerms::key($item->charge->student_year_id, $item->position),
            'feeItemId' => $item->student_charge_id,
            'feeItem' => $this->feeItem($item, $latest),
            'part' => $item->name,
            'dueOn' => $item->due_on->format('M j, Y'),
            'overdue' => $item->due_on->lt($today),
            'left' => $item->amount_centavos - $item->paid_centavos,
        ])->values()->all();
    }

    /** "Tuition · Q1", and "(2025-2026)" after it when it is from an earlier year. */
    public function label(StudentInstallment $item, ?int $latestYearId): string
    {
        return $this->withYear("{$item->charge->label()} · {$item->name}", $item, $latestYearId);
    }

    /** "Tuition", and "(2025-2026)" after it when it is from an earlier year. */
    public function feeItem(StudentInstallment $item, ?int $latestYearId): string
    {
        return $this->withYear($item->charge->label(), $item, $latestYearId);
    }

    /** The name as given, with the item's school year after it when that is not the latest. */
    private function withYear(string $name, StudentInstallment $item, ?int $latestYearId): string
    {
        $year = $item->charge->studentYear->schoolYear;

        return $year->id === $latestYearId ? $name : "{$name} ({$year->name})";
    }

    /** The school year of the student's newest yearly record. */
    public function latestYearId(Student $student): ?int
    {
        return $student->years()
            ->join('school_years', 'school_years.id', '=', 'student_years.school_year_id')
            ->orderByDesc('school_years.starts_on')
            ->value('student_years.school_year_id');
    }
}
