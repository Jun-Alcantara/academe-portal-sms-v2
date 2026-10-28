<?php

namespace App\Http\Controllers\School;

use App\Admission\AnswerSheet;
use App\Enums\ApplicantStage;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\FeeItemOption;
use App\Models\GradeLevel;
use App\Models\PaymentPlan;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every application sent to the school, newest first, and one application
 * in full: every answer, how it was decided, and the student it made.
 *
 * Approving, declining, sending back and the waiting list are
 * ApplicationDecisionController's. Both sit
 * behind the Review applicants permission; an application of another
 * school is never found, because Application is scoped to this one.
 */
class ApplicantController extends Controller
{
    private const PER_PAGE = 25;

    /** What the year filter sends for "Every school year". */
    private const EVERY_YEAR = 'all';

    /** What the plan filter sends for applications where staff will choose the plan. */
    private const NO_PLAN = 'staff';

    public function index(Request $request): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $search = trim($request->string('search')->toString());
        $yearId = $this->yearFilter($request, $school);
        $gradeId = $request->integer('grade') ?: null;
        $plan = $request->input('plan') === self::NO_PLAN ? self::NO_PLAN : ($request->integer('plan') ?: null);
        $stage = ApplicantStage::tryFrom((string) $request->input('status'));
        $sentFrom = $this->date($request->input('sent_from'));
        $sentTo = $this->date($request->input('sent_to'));

        $applications = $school->applications()
            ->with(['schoolYear', 'gradeLevel', 'paymentPlan', 'student.years'])
            ->when($yearId !== null, fn ($query) => $query->where('school_year_id', $yearId))
            ->when($gradeId !== null, fn ($query) => $query->where('grade_level_id', $gradeId))
            ->when($plan === self::NO_PLAN, fn ($query) => $query->whereNull('payment_plan_id'))
            ->when(is_int($plan), fn ($query) => $query->where('payment_plan_id', $plan))
            ->when($stage !== null, fn ($query) => $query->inStage($stage))
            // Whole days, from the start of the first to the end of the last.
            ->when($sentFrom !== null, fn ($query) => $query->where('created_at', '>=', $sentFrom->startOfDay()))
            ->when($sentTo !== null, fn ($query) => $query->where('created_at', '<=', $sentTo->endOfDay()))
            ->when($search !== '', fn ($query) => $query->matching($search))
            // The waiting list reads oldest first: the order seats are given out in.
            ->when($stage === ApplicantStage::WaitingList, fn ($query) => $query->oldest()->oldest('id'), fn ($query) => $query->latest()->latest('id'))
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
                    'submittedOn' => $application->created_at->format('M j, Y'),
                    'status' => $application->stage()->label(),
                    'statusTone' => $application->stage()->tone(),
                    'url' => route('school.applicants.show', $application),
                ])
                ->values(),
            'page' => $applications->currentPage(),
            'pageCount' => $applications->lastPage(),
            'total' => $applications->total(),
            'filters' => [
                'search' => $search,
                'year' => $yearId,
                'grade' => $gradeId,
                'plan' => $plan === null ? null : (string) $plan,
                'status' => $stage?->value,
                'sentFrom' => $sentFrom?->toDateString(),
                'sentTo' => $sentTo?->toDateString(),
            ],
            'paymentPlans' => $school->paymentPlans()->orderBy('name')->get()
                ->map(fn (PaymentPlan $plan) => ['id' => $plan->id, 'name' => $plan->name])
                ->values(),
            'statuses' => ApplicantStage::options(),
            'gradeLevels' => $school->gradeLevels()->inUse()->inTeachingOrder()->get()
                ->map(fn (GradeLevel $level) => ['id' => $level->id, 'name' => $level->name])
                ->values(),
            'schoolYears' => $school->schoolYears()->orderByDesc('starts_on')->get()
                ->map(fn (SchoolYear $year) => ['id' => $year->id, 'name' => $year->name])
                ->values(),
            'listUrl' => route('school.applicants'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /**
     * The school year the list is narrowed to, or null for every year.
     *
     * Opened without choosing, it shows the latest year taking applications,
     * since that is where new ones are arriving. "all" asks for every year.
     * A school taking applications for no year sees every year.
     */
    private function yearFilter(Request $request, School $school): ?int
    {
        if (! $request->has('year')) {
            return $school->schoolYears()->takingApplications()->orderByDesc('starts_on')->value('id');
        }

        return $request->input('year') === self::EVERY_YEAR ? null : ($request->integer('year') ?: null);
    }

    public function show(Request $request, Application $application, AnswerSheet $sheet): Response
    {
        $application->load(['schoolYear', 'gradeLevel', 'paymentPlan', 'documents', 'decidedBy', 'staffNoteBy', 'student.guardians', 'student.years']);

        return Inertia::render('School/Applicants/Show', [
            'application' => [
                'id' => $application->id,
                'reference' => $application->reference,
                'studentName' => $application->studentName(),
                'status' => $application->stage()->label(),
                'statusTone' => $application->stage()->tone(),
                'gradeLevel' => $application->gradeLevel->name,
                'schoolYear' => $application->schoolYear->name,
                'category' => $application->student_category->label(),
                'plan' => $application->paymentPlan?->name,
                'sizes' => $this->sizes($application),
                'guardianName' => $application->guardianName(),
                'guardianEmail' => $application->guardian_email,
                'submittedOn' => $application->created_at->format('F j, Y'),
                // Set once the family has sent it again after it was sent back.
                'resubmittedOn' => $application->resubmitted_at?->format('F j, Y'),
            ],
            // The latest note sent to the family, while it is with them or on the waiting list, or after they changed it.
            'staffNote' => $application->staff_note_at === null || $application->status->isDecided() ? null : [
                'status' => $application->status->value,
                'text' => $application->staff_note,
                'by' => $application->staffNoteBy?->name ?? 'A former staff member',
                'on' => $application->staff_note_at->format('F j, Y \a\t g:i A'),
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
            'sendBackUrl' => route('school.applicants.send-back', $application),
            'waitlistUrl' => route('school.applicants.waitlist', $application),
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

    /**
     * The sizes the parent picked on the form, as "Uniform: Medium". A size
     * the school has since removed is left out rather than guessed at.
     *
     * @return list<array{item: string, size: string}>
     */
    private function sizes(Application $application): array
    {
        $picked = $application->sizes ?? [];

        return FeeItemOption::query()
            ->whereKey(array_values($picked))
            ->with('feeItem')
            ->get()
            ->filter(fn (FeeItemOption $option) => (int) ($picked[$option->fee_item_id] ?? 0) === $option->id)
            ->sortBy(fn (FeeItemOption $option) => $option->feeItem->name)
            ->map(fn (FeeItemOption $option) => ['item' => $option->feeItem->name, 'size' => $option->name])
            ->values()
            ->all();
    }

    /**
     * A date from the filter, as typed (YYYY-MM-DD), or null when it is
     * missing or not a real date. A bad date is ignored rather than refused:
     * it only narrows a list.
     */
    private function date(mixed $value): ?Carbon
    {
        if (! is_string($value) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        $date = Carbon::createFromFormat('Y-m-d', $value);

        return $date !== false && $date->toDateString() === $value ? $date : null;
    }
}
