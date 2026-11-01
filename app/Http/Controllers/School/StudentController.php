<?php

namespace App\Http\Controllers\School;

use App\Admission\AnswerSheet;
use App\Admission\DefaultAdmissionForm;
use App\Enrollment\StudentPage;
use App\Enums\Permission;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentYear;
use App\Payments\PaymentRows;
use App\Payments\PaymentTerms;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The school's students for one school year, and one student's page.
 *
 * A simple list on purpose: number, name, grade level, section and status,
 * filtered by status and searched by name or number. Filtered to Pending
 * enrollment it is everyone approved and still waiting for a section. The
 * full masterlist, with its columns and export, is designed separately.
 *
 * Both sit behind Enroll students. A student of another school is never
 * found, because Student and StudentYear are scoped to this one.
 */
class StudentController extends Controller
{
    private const PER_PAGE = 25;

    /** The student page's tabs, the first opening when the address names none. */
    public const TABS = ['information', 'fees', 'documents'];

    public function index(Request $request): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $search = trim($request->string('search')->toString());
        $year = $this->yearFilter($request, $school);
        $status = StudentStatus::tryFrom($request->string('status')->toString());

        $records = StudentYear::query()
            ->join('students', 'students.id', '=', 'student_years.student_id')
            ->select('student_years.*')
            ->with(['student', 'gradeLevel', 'section'])
            ->where('student_years.school_year_id', $year?->id)
            ->when($status !== null, fn ($query) => $query->where('student_years.status', $status))
            ->when($search !== '', fn ($query) => $query->whereHas('student', fn ($query) => $query->matching($search)))
            ->orderBy('students.last_name')
            ->orderBy('students.first_name')
            ->orderBy('students.id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('School/Students/Index', [
            'students' => $records->getCollection()
                ->map(fn (StudentYear $record) => [
                    'id' => $record->id,
                    'number' => $record->student->student_number,
                    'name' => $record->student->sortName(),
                    'gradeLevel' => $record->gradeLevel->name,
                    'section' => $record->section?->name,
                    'status' => $record->status->label(),
                    'statusTone' => $record->status->tone(),
                    'url' => route('school.students.show', $record->student),
                ])
                ->values(),
            'page' => $records->currentPage(),
            'pageCount' => $records->lastPage(),
            'total' => $records->total(),
            'filters' => ['search' => $search, 'year' => $year?->id, 'status' => $status?->value],
            'statuses' => StudentStatus::options(),
            'schoolYears' => $school->schoolYears()->orderByDesc('starts_on')->get()
                ->map(fn (SchoolYear $schoolYear) => ['id' => $schoolYear->id, 'name' => $schoolYear->name])
                ->values(),
            'listUrl' => route('school.students'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /**
     * One student, in three tabs: what the family told the school and where
     * the student stands each year; their fees; and the files sent with the
     * application. Which tab opens comes from the address, so a save made
     * on the Fees tab lands back on it.
     */
    public function show(Request $request, Student $student, StudentPage $page, AnswerSheet $sheet, PaymentRows $rows, PaymentTerms $terms): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $canGiveDiscounts = $request->user()->can(Permission::GiveDiscounts->value);
        $canReviewApplicants = $request->user()->can(Permission::ReviewApplicants->value);

        $application = $student->application?->load('documents');
        // The year and grade level applied for are the student's details already, so "Applying for" would repeat them.
        $answers = $application === null ? [] : $sheet->for($application, leaveOut: [DefaultAdmissionForm::LOCKED_GROUP]);

        return Inertia::render('School/Students/Show', [
            'student' => [
                'name' => $student->fullName(),
                'number' => $student->student_number,
                'birthdate' => $student->birthdate->format('F j, Y'),
                'gender' => $student->gender,
            ],
            'tab' => in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : self::TABS[0],
            'details' => $this->withoutFiles($answers),
            'documents' => $this->files($answers, $canReviewApplicants),
            'years' => $page->years($school, $student, $canGiveDiscounts, $request->user()->can(Permission::AddCharges->value)),
            'plans' => $terms->of($student, withSettled: true),
            'payments' => $student->payments()->with(PaymentRows::WITH)->latest('paid_on')->latest('id')->get()
                ->map(fn (Payment $payment) => $rows->row($payment, $request->user()->can(Permission::VoidPayments->value)))
                ->values(),
            'recordPaymentUrl' => $request->user()->can(Permission::RecordPayments->value)
                ? route('school.payments.collect.show', $student)
                : null,
            'can' => ['giveDiscounts' => $canGiveDiscounts, 'openDocuments' => $canReviewApplicants],
            'listUrl' => route('school.students'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /**
     * The application's answers for the Information tab, with the files
     * taken out: those have a tab of their own.
     *
     * @param  list<array{label: string, answers: list<array<string, mixed>>}>  $groups
     * @return list<array{label: string, answers: list<array<string, mixed>>}>
     */
    private function withoutFiles(array $groups): array
    {
        return collect($groups)
            ->map(fn (array $group) => [
                'label' => $group['label'],
                'answers' => array_values(array_filter($group['answers'], fn (array $answer) => ! $answer['isFile'])),
            ])
            ->filter(fn (array $group) => $group['answers'] !== [])
            ->values()
            ->all();
    }

    /**
     * Every file question on the application, with the file sent for it, or
     * none where nothing was sent.
     *
     * Opened the way the applicant's page opens them, through a link that
     * lasts five minutes, and only by staff who may review applicants:
     * these are minors' papers, and reaching the student's page does not
     * widen who may read them. Others see the list without the links.
     *
     * @param  list<array{label: string, answers: list<array<string, mixed>>}>  $groups
     * @return list<array{key: string, label: string, name: string|null, url: string|null}>
     */
    private function files(array $groups, bool $canOpen): array
    {
        return collect($groups)
            ->flatMap(fn (array $group) => $group['answers'])
            ->filter(fn (array $answer) => $answer['isFile'])
            ->map(fn (array $answer) => [
                'key' => $answer['key'],
                'label' => $answer['label'],
                'name' => $answer['document']['name'] ?? null,
                'url' => $canOpen ? ($answer['document']['url'] ?? null) : null,
            ])
            ->values()
            ->all();
    }

    /**
     * The school year the list shows. Opened without choosing, it is the
     * latest year taking applications, the same one Applicants opens on,
     * since that is where newly approved students are waiting. A school
     * taking applications for no year sees its running year.
     */
    private function yearFilter(Request $request, School $school): ?SchoolYear
    {
        if ($request->filled('year')) {
            return $school->schoolYears()->find($request->integer('year'));
        }

        return $school->schoolYears()->takingApplications()->orderByDesc('starts_on')->first()
            ?? $school->activeSchoolYear()->first();
    }
}
