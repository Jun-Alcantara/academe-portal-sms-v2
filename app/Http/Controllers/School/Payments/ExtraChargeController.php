<?php

namespace App\Http\Controllers\School\Payments;

use App\Enums\Permission;
use App\Enums\StudentStatus;
use App\Fees\ExtraChargeRows;
use App\Fees\ExtraCharges;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Payments\RemoveExtraChargeRequest;
use App\Http\Requests\School\Payments\StoreExtraChargeRequest;
use App\Models\FeeItem;
use App\Models\FeeItemOption;
use App\Models\Student;
use App\Models\StudentCharge;
use App\Models\StudentYear;
use App\Payments\FindStudents;
use App\Payments\Peso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Single student charge (SV-045): find the student, add what they are being
 * charged for, and take back one added by mistake.
 *
 * Its own pages under Add charges rather than part of the student's page,
 * which needs Enroll students: a cashier charges without enrolling anyone.
 */
class ExtraChargeController extends Controller
{
    public function __construct(
        private readonly ExtraCharges $charges,
        private readonly ExtraChargeRows $rows,
    ) {}

    public function index(Request $request, FindStudents $students): Response
    {
        $search = trim((string) $request->query('search', ''));

        return Inertia::render('School/Payments/Charges/Index', [
            'search' => $search,
            'students' => $search === '' ? [] : $students->matching($search, 'school.payments.charges.show'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function show(Request $request, Student $student): Response
    {
        $years = $this->openYears($student);

        return Inertia::render('School/Payments/Charges/Show', [
            'student' => [
                'name' => $student->fullName(),
                'number' => $student->student_number,
                'url' => $request->user()->can(Permission::EnrollStudents->value)
                    ? route('school.students.show', $student)
                    : null,
            ],
            'years' => $years
                ->map(fn (StudentYear $record) => [
                    'id' => $record->id,
                    'label' => "{$record->schoolYear->name} · {$record->gradeLevel->name}",
                ])
                ->values(),
            'feeItems' => $this->feeItems($years),
            'charges' => $this->rows->rows(
                StudentCharge::query()
                    ->where('is_extra', true)
                    ->whereIn('student_year_id', $student->years()->select('id'))
                    ->with(ExtraChargeRows::WITH)
                    ->latest('id')
                    ->get(),
                manage: true,
                canVoid: $request->user()->can(Permission::VoidPayments->value),
            ),
            'today' => today()->toDateString(),
            'saveUrl' => route('school.payments.charges.store', $student),
            'searchUrl' => route('school.payments.charges'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function store(StoreExtraChargeRequest $request, Student $student): RedirectResponse
    {
        $charge = $this->charges->add(
            $request->record(),
            $request->item(),
            $request->option(),
            $request->details(),
            $request->user(),
        );

        return redirect()->route('school.payments.charges.show', $student)
            ->with('status', "Charge added: {$charge->label()}, ".Peso::format($charge->price_centavos).'.');
    }

    public function remove(RemoveExtraChargeRequest $request, Student $student, StudentCharge $charge): RedirectResponse
    {
        abort_unless($charge->is_extra && $charge->studentYear()->where('student_id', $student->id)->exists(), 404);

        $charge = $this->charges->remove($charge, $request->validated('reason'), $request->user());

        return redirect()->route('school.payments.charges.show', $student)
            ->with('status', "{$charge->label()} removed. It is no longer owed.");
    }

    /**
     * The student's records a charge can go on: Enrolled, in a school year
     * that has not closed. Latest school year first.
     *
     * @return Collection<int, StudentYear>
     */
    private function openYears(Student $student): Collection
    {
        return $student->years()
            ->where('status', StudentStatus::Enrolled)
            ->with(['schoolYear', 'gradeLevel'])
            ->get()
            ->filter(fn (StudentYear $record) => $record->schoolYear->allowsChanges())
            ->sortByDesc(fn (StudentYear $record) => $record->schoolYear->starts_on)
            ->values();
    }

    /**
     * The fee items in use, A to Z, each with its sizes and, for an item
     * without sizes, its price on each open record's plan, by record id,
     * so the screen can fill the amount in for whichever year is picked.
     *
     * @param  Collection<int, StudentYear>  $years
     * @return list<array{id: int, name: string, options: list<array{id: int, name: string, price: int}>, listPrices: object}>
     */
    private function feeItems(Collection $years): array
    {
        $prices = $years->mapWithKeys(fn (StudentYear $record) => [$record->id => $this->charges->listPrices($record)]);

        return FeeItem::query()
            ->inUse()
            ->with('options')
            ->orderBy('name')
            ->get()
            ->map(fn (FeeItem $item) => [
                'id' => $item->id,
                'name' => $item->name,
                'options' => $item->options
                    ->map(fn (FeeItemOption $option) => ['id' => $option->id, 'name' => $option->name, 'price' => $option->price_centavos])
                    ->values()
                    ->all(),
                // An object even when empty, so the screen can always look a year up in it.
                'listPrices' => (object) $prices
                    ->map(fn (array $byItem) => $byItem[$item->id] ?? null)
                    ->filter(fn (?int $price) => $price !== null)
                    ->all(),
            ])
            ->values()
            ->all();
    }
}
