<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use App\Models\AdmissionFormField;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\SchoolYear;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every application sent to the school, newest first.
 *
 * A list only for now. One application's full page, and approving or
 * declining it, come with review (SV-023).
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
}
