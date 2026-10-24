<?php

namespace App\Http\Controllers\School;

use App\Admission\AnswerSheet;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\AdmissionFormField;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every application sent to the school, newest first, and one application
 * in full: every answer, how it was decided, and the student it made.
 *
 * Approving and declining are ApplicationDecisionController's. Both sit
 * behind the Review applicants permission; an application of another
 * school is never found, because Application is scoped to this one.
 */
class ApplicantController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $search = trim($request->string('search')->toString());
        $yearId = $request->integer('year') ?: null;

        // Every question the school has ever asked, removed ones too, so an old file keeps its label.
        $labels = AdmissionFormField::query()->pluck('label', 'key');

        $applications = $school->applications()
            ->with(['schoolYear', 'gradeLevel', 'paymentPlan', 'documents'])
            ->when($yearId !== null, fn ($query) => $query->where('school_year_id', $yearId))
            ->when($search !== '', fn ($query) => $query->matching($search))
            ->latest()
            ->latest('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('School/Applicants/Index', [
            'applications' => $applications->getCollection()
                ->map(fn (Application $application) => [
                    'id' => $application->id,
                    'reference' => $application->reference,
                    'studentName' => $application->studentName(),
                    'category' => $application->student_category->label(),
                    'gradeLevel' => $application->gradeLevel->name,
                    'schoolYear' => $application->schoolYear->name,
                    // Null when the school leaves the plan to staff at enrollment.
                    'plan' => $application->paymentPlan?->name,
                    'guardianName' => $application->guardianName(),
                    'guardianEmail' => $application->guardian_email,
                    'submittedOn' => $application->created_at->toDateString(),
                    'status' => $application->status->label(),
                    'statusTone' => $application->status->tone(),
                    'url' => route('school.applicants.show', $application),
                    // Each opens through a link made fresh on the click; see ApplicationDocumentController.
                    'documents' => $application->documents
                        ->map(fn (ApplicationDocument $document) => [
                            'id' => $document->id,
                            'label' => $labels[$document->field_key] ?? 'Document',
                            'name' => $document->original_name,
                            'url' => route('school.applicants.document', [$application, $document]),
                        ])
                        ->values(),
                ])
                ->values(),
            'page' => $applications->currentPage(),
            'pageCount' => $applications->lastPage(),
            'total' => $applications->total(),
            'filters' => ['search' => $search, 'year' => $yearId],
            'schoolYears' => $school->schoolYears()->orderByDesc('starts_on')->get()
                ->map(fn (SchoolYear $year) => ['id' => $year->id, 'name' => $year->name])
                ->values(),
            'listUrl' => route('school.applicants'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function show(Request $request, Application $application, AnswerSheet $sheet): Response
    {
        $application->load(['schoolYear', 'gradeLevel', 'paymentPlan', 'documents', 'decidedBy', 'student.guardians']);

        return Inertia::render('School/Applicants/Show', [
            'application' => [
                'id' => $application->id,
                'reference' => $application->reference,
                'studentName' => $application->studentName(),
                'status' => $application->status->label(),
                'statusTone' => $application->status->tone(),
                'gradeLevel' => $application->gradeLevel->name,
                'schoolYear' => $application->schoolYear->name,
                'category' => $application->student_category->label(),
                'plan' => $application->paymentPlan?->name,
                'guardianName' => $application->guardianName(),
                'guardianEmail' => $application->guardian_email,
                'submittedOn' => $application->created_at->format('F j, Y'),
            ],
            'groups' => $sheet->for($application),
            'decision' => $application->status->isDecided() ? [
                'status' => $application->status->value,
                'by' => $application->decidedBy?->name ?? 'A former staff member',
                'on' => $application->decided_at?->format('F j, Y \a\t g:i A'),
                'reason' => $application->decline_reason,
            ] : null,
            'lookalikes' => $application->lookalikes()->orderBy('id')->get()
                ->map(fn (Application $other) => [
                    'reference' => $other->reference,
                    'status' => $other->status->label(),
                    'url' => route('school.applicants.show', $other),
                ])
                ->values(),
            'student' => $this->student($application->student),
            'can' => [
                'decide' => ! $application->status->isDecided(),
                'editNumber' => $request->user()->can(Permission::EditStudentNumbers->value),
            ],
            'approveUrl' => route('school.applicants.approve', $application),
            'declineUrl' => route('school.applicants.decline', $application),
            'listUrl' => route('school.applicants'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /**
     * The student an approval made, with only what a school may know of
     * their guardians: who they are and how to reach them. Never the
     * guardian's other children or schools.
     *
     * @return array<string, mixed>|null
     */
    private function student(?Student $student): ?array
    {
        return $student === null ? null : [
            'number' => $student->student_number,
            'numberUrl' => route('school.students.number', $student),
            'guardians' => $student->guardians
                ->map(fn (User $guardian) => [
                    'id' => $guardian->id,
                    'name' => $guardian->name,
                    'email' => $guardian->email,
                    'relationship' => $guardian->pivot->relationship,
                    'joined' => ! $guardian->hasNotJoined(),
                ])
                ->values(),
        ];
    }
}
