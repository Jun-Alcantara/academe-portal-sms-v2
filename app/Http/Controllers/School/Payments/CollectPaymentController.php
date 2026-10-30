<?php

namespace App\Http\Controllers\School\Payments;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Payments\RecordPaymentRequest;
use App\Models\Payment;
use App\Models\PaymentInstructionMethod;
use App\Models\School;
use App\Models\Student;
use App\Payments\NotifyFamily;
use App\Payments\OpenItems;
use App\Payments\PaymentRows;
use App\Payments\PaymentTerms;
use App\Payments\Peso;
use App\Payments\RecordPayment;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The cashier's counter: find the student, see what they owe, write down
 * what the family paid.
 *
 * Its own pages under Record payments rather than part of the student's
 * page, which needs Enroll students: a cashier takes money without
 * enrolling anyone.
 */
class CollectPaymentController extends Controller
{
    /** How many of their own latest payments the cashier sees under the search. */
    private const RECENT = 10;

    public function __construct(
        private readonly OpenItems $items,
        private readonly PaymentTerms $terms,
        private readonly PaymentRows $rows,
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        return Inertia::render('School/Payments/Collect', [
            'search' => $search,
            'students' => $search === '' ? [] : $this->matching($search),
            'recentPayments' => $this->recentBy($request),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /**
     * The latest payments the person at the counter recorded themself,
     * newest first, voided ones included, each leading back to its student.
     *
     * @return list<array<string, mixed>>
     */
    private function recentBy(Request $request): array
    {
        $canVoid = $request->user()->can(Permission::VoidPayments->value);

        return Payment::query()
            ->where('recorded_by', $request->user()->id)
            ->with(PaymentRows::WITH)
            ->latest('id')
            ->limit(self::RECENT)
            ->get()
            ->map(fn (Payment $payment) => [
                ...$this->rows->row($payment, $canVoid),
                'url' => route('school.payments.collect.show', $payment->student_id),
            ])
            ->values()
            ->all();
    }

    public function show(Request $request, Student $student): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $open = $this->items->of($student);
        $canVoid = $request->user()->can(Permission::VoidPayments->value);

        return Inertia::render('School/Payments/Record', [
            'student' => [
                'name' => $student->fullName(),
                'number' => $student->student_number,
                'url' => $request->user()->can(Permission::EnrollStudents->value)
                    ? route('school.students.show', $student)
                    : null,
            ],
            'items' => $this->items->describe($student, $open),
            'plans' => $this->terms->of($student),
            'paidBy' => $this->paidByOptions($school),
            'today' => today()->toDateString(),
            'payments' => $student->payments()->with(PaymentRows::WITH)->latest('paid_on')->latest('id')->get()
                ->map(fn ($payment) => $this->rows->row($payment, $canVoid))
                ->values(),
            'saveUrl' => route('school.payments.collect.store', $student),
            'collectUrl' => route('school.payments.collect'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function store(RecordPaymentRequest $request, Student $student, RecordPayment $recorder, NotifyFamily $family): RedirectResponse
    {
        $payment = $recorder->record(
            app(CurrentSchool::class)->getOrFail(),
            $student,
            $request->category(),
            $request->method(),
            $request->details(),
            $request->lines(),
            $request->user(),
        );

        $family->recorded($payment);

        return redirect()->route('school.payments.collect.show', $student)
            ->with('status', 'Payment saved: '.Peso::format($payment->amount_centavos).", invoice no. {$payment->or_number}.");
    }

    /**
     * What Paid by offers: Cash, then the school's payment methods from
     * Payment Settings, each with the category it is counted under.
     *
     * @return list<array{value: string, label: string, name: string, isCash: bool}>
     */
    private function paidByOptions(School $school): array
    {
        $methods = RecordPaymentRequest::methodsOf($school)
            ->map(fn (PaymentInstructionMethod $method) => [
                'value' => (string) $method->id,
                'label' => "{$method->name} ({$method->category->name})",
                'name' => $method->name,
                'isCash' => false,
            ]);

        return [
            ['value' => RecordPaymentRequest::CASH, 'label' => 'Cash', 'name' => 'Cash', 'isCash' => true],
            ...$methods->values()->all(),
        ];
    }

    /**
     * Students matching what the cashier typed, with what each still owes,
     * so the right one is easy to pick out.
     *
     * @return list<array{id: int, name: string, number: string|null, owed: int, url: string}>
     */
    private function matching(string $search): array
    {
        $owed = DB::table('student_installments')
            ->join('student_charges', 'student_charges.id', '=', 'student_installments.student_charge_id')
            ->join('student_years', 'student_years.id', '=', 'student_charges.student_year_id')
            ->whereColumn('student_years.student_id', 'students.id')
            ->selectRaw('COALESCE(SUM(student_installments.amount_centavos), 0) - COALESCE(SUM(student_installments.paid_centavos), 0)');

        return Student::query()
            ->matching($search)
            ->select('students.*')
            ->selectSub($owed, 'owed_centavos')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(20)
            ->get()
            ->map(fn (Student $student) => [
                'id' => $student->id,
                'name' => $student->sortName(),
                'number' => $student->student_number,
                'owed' => (int) $student->owed_centavos,
                'url' => route('school.payments.collect.show', $student),
            ])
            ->all();
    }
}
