<?php

namespace App\Http\Controllers\School;

use App\Enrollment\StudentPage;
use App\Enums\Permission;
use App\Enums\SchoolYearStatus;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentYear;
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

    public function show(Request $request, Student $student, StudentPage $page): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $canGiveDiscounts = $request->user()->can(Permission::GiveDiscounts->value);

        return Inertia::render('School/Students/Show', [
            'student' => [
                'name' => $student->fullName(),
                'number' => $student->student_number,
                'birthdate' => $student->birthdate->format('F j, Y'),
                'gender' => $student->gender,
            ],
            'applicationUrl' => $student->application_id !== null && $request->user()->can(Permission::ReviewApplicants->value)
                ? route('school.applicants.show', $student->application_id)
                : null,
            'years' => $page->years($school, $student, $canGiveDiscounts),
            'can' => ['giveDiscounts' => $canGiveDiscounts],
            'listUrl' => route('school.students'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /**
     * The school year the list shows. Opened without choosing, it is the
     * upcoming year if there is one, since that is where enrollment is
     * happening, and the running year otherwise.
     */
    private function yearFilter(Request $request, School $school): ?SchoolYear
    {
        if ($request->filled('year')) {
            return $school->schoolYears()->find($request->integer('year'));
        }

        return $school->schoolYears()->where('status', SchoolYearStatus::Upcoming)->orderBy('starts_on')->first()
            ?? $school->schoolYears()->where('status', SchoolYearStatus::Active)->first();
    }
}
