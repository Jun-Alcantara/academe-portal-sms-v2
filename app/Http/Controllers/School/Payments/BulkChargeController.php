<?php

namespace App\Http\Controllers\School\Payments;

use App\Enums\StudentStatus;
use App\Fees\BulkChargeRows;
use App\Fees\BulkCharges;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Payments\AddBulkChargeStudentsRequest;
use App\Http\Requests\School\Payments\StoreBulkChargeRequest;
use App\Models\BulkCharge;
use App\Models\FeeItem;
use App\Models\FeeItemOption;
use App\Models\GradeLevel;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\StudentCharge;
use App\Models\StudentYear;
use App\Tenancy\CurrentSchool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Bulk charges (SV-045): one charge given to many students of a school year
 * at once, such as a field trip for Grade 5.
 *
 * Made in two steps on one page: what and for whom, then the students it
 * will reach, all ticked, for staff to untick anyone who should not pay.
 * Opened again later, it shows who has it and adds students who enrolled
 * since. Removing one student's share is done on that student's own charge
 * page, so it never touches the rest.
 */
class BulkChargeController extends Controller
{
    /** How the students of a bulk charge are grouped on its page, in order. */
    private const STATE_ORDER = ['charged', 'removed', 'not_charged'];

    public function __construct(
        private readonly BulkCharges $bulkCharges,
        private readonly BulkChargeRows $rows,
    ) {}

    /** Every bulk charge, newest first, with how many students still have it. */
    public function index(): Response
    {
        $bulks = BulkCharge::query()
            ->with(BulkChargeRows::WITH)
            ->withCount(['charges as charged_count' => fn (Builder $query) => $query->whereNull('removed_at')])
            ->latest('id')
            ->get();

        $targets = $this->rows->targets($bulks);

        return Inertia::render('School/Payments/BulkCharges/Index', [
            'bulkCharges' => $bulks->map(fn (BulkCharge $bulk) => [
                ...$this->rows->summary($bulk, $targets[$bulk->id]),
                'charged' => (int) $bulk->charged_count,
                'url' => route('school.payments.bulk_charges.show', $bulk),
            ])->values(),
            'createUrl' => route('school.payments.bulk_charges.create'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    /**
     * Everything both steps need at once, so going from one to the other
     * and back never waits on the server: the open years, what can be
     * charged, the groups, and every student enrolled in those years.
     */
    public function create(): Response
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $years = StoreBulkChargeRequest::openYearsOf();
        $yearIds = $years->modelKeys();

        $levels = $school->gradeLevels()->inUse()->inTeachingOrder()->get();
        $order = $levels->pluck('id')->flip();

        return Inertia::render('School/Payments/BulkCharges/Create', [
            'years' => $years->map(fn (SchoolYear $year) => ['id' => $year->id, 'name' => $year->name])->values(),
            'defaultYearId' => $years->first()?->id,
            'feeItems' => $school->feeItems()->inUse()->with('options')->orderBy('name')->get()
                ->map(fn (FeeItem $item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                    'options' => $item->options->map(fn (FeeItemOption $option) => [
                        'id' => $option->id,
                        'name' => $option->name,
                        'price' => $option->price_centavos,
                    ])->values(),
                ])->values(),
            'gradeLevels' => $levels->map(fn (GradeLevel $level) => ['id' => $level->id, 'name' => $level->name])->values(),
            'sections' => $school->sections()->whereIn('school_year_id', $yearIds)->get()
                ->sortBy([
                    fn (Section $a, Section $b) => ($order[$a->grade_level_id] ?? PHP_INT_MAX) <=> ($order[$b->grade_level_id] ?? PHP_INT_MAX),
                    fn (Section $a, Section $b) => strcasecmp($a->name, $b->name),
                ])
                ->map(fn (Section $section) => [
                    'id' => $section->id,
                    'name' => $section->name,
                    'gradeLevelId' => $section->grade_level_id,
                    'schoolYearId' => $section->school_year_id,
                ])->values(),
            'students' => $this->enrolledIn($yearIds),
            'today' => today()->toDateString(),
            'storeUrl' => route('school.payments.bulk_charges.store'),
            'indexUrl' => route('school.payments.bulk_charges'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function store(StoreBulkChargeRequest $request): RedirectResponse
    {
        $ids = $request->studentYearIds();

        $bulk = $this->bulkCharges->create(
            $request->schoolYear(),
            $request->feeItem(),
            $request->option(),
            $request->details(),
            $ids,
            $request->user(),
        );

        return redirect()->route('school.payments.bulk_charges.show', $bulk)
            ->with('status', "{$bulk->label()} charged to ".count($ids).' '.Str::plural('student', count($ids)).'.');
    }

    /**
     * One bulk charge: everyone enrolled in its group now, and anyone who
     * has a charge from it, whether or not they still are. Those charged
     * first, then those removed, then those without it, A to Z within each.
     */
    public function show(BulkCharge $bulkCharge): Response
    {
        $bulkCharge->load(BulkChargeRows::WITH);
        $year = $bulkCharge->schoolYear;

        $reach = $this->bulkCharges->reach($year, $bulkCharge->target_type, $bulkCharge->target_ids)->select('student_years.id');
        $fromIt = fn ($query) => $query->where('bulk_charge_id', $bulkCharge->id);

        $students = StudentYear::query()
            ->where(fn (Builder $query) => $query->whereIn('student_years.id', $reach)->orWhereHas('charges', $fromIt))
            ->with(['student', 'gradeLevel', 'section', 'charges' => fn ($query) => $fromIt($query)->withSum('installments', 'paid_centavos')])
            ->get()
            ->map(function (StudentYear $record) {
                $charge = $record->charges->first();

                return [
                    'id' => $record->id,
                    'name' => $record->student->sortName(),
                    'number' => $record->student->student_number,
                    'gradeLevel' => $record->gradeLevel->name,
                    'section' => $record->section?->name,
                    'state' => $this->state($charge),
                    'paid' => (int) ($charge?->installments_sum_paid_centavos ?? 0),
                    'chargeUrl' => route('school.payments.charges.show', $record->student_id),
                ];
            })
            ->sortBy([
                fn (array $a, array $b) => array_search($a['state'], self::STATE_ORDER) <=> array_search($b['state'], self::STATE_ORDER),
                fn (array $a, array $b) => strcasecmp($a['name'], $b['name']),
            ])
            ->values();

        return Inertia::render('School/Payments/BulkCharges/Show', [
            'bulkCharge' => $this->rows->summary($bulkCharge, $this->rows->targets(collect([$bulkCharge]))[$bulkCharge->id]),
            'students' => $students,
            'addUrl' => $year->allowsChanges() ? route('school.payments.bulk_charges.students', $bulkCharge) : null,
            'indexUrl' => route('school.payments.bulk_charges'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function addStudents(AddBulkChargeStudentsRequest $request, BulkCharge $bulkCharge): RedirectResponse
    {
        $count = $this->bulkCharges->addStudents($bulkCharge, $request->studentYearIds(), $request->user());

        return redirect()->route('school.payments.bulk_charges.show', $bulkCharge)
            ->with('status', "{$bulkCharge->label()} charged to {$count} more ".Str::plural('student', $count).'.');
    }

    /** Where one student stands with a bulk charge, from their charge from it, if any. */
    private function state(?StudentCharge $charge): string
    {
        return match (true) {
            $charge === null => 'not_charged',
            $charge->isRemoved() => 'removed',
            default => 'charged',
        };
    }

    /**
     * Every student Enrolled in these years, A to Z, with the year, grade
     * level and section the screen filters them by.
     *
     * @param  list<int>  $yearIds
     * @return list<array<string, mixed>>
     */
    private function enrolledIn(array $yearIds): array
    {
        return StudentYear::query()
            ->join('students', 'students.id', '=', 'student_years.student_id')
            ->select('student_years.*')
            ->with(['student', 'gradeLevel', 'section'])
            ->whereIn('student_years.school_year_id', $yearIds)
            ->where('student_years.status', StudentStatus::Enrolled)
            ->orderBy('students.last_name')
            ->orderBy('students.first_name')
            ->orderBy('students.id')
            ->get()
            ->map(fn (StudentYear $record) => [
                'id' => $record->id,
                'name' => $record->student->sortName(),
                'number' => $record->student->student_number,
                'schoolYearId' => $record->school_year_id,
                'gradeLevelId' => $record->grade_level_id,
                'sectionId' => $record->section_id,
                'gradeLevel' => $record->gradeLevel->name,
                'section' => $record->section?->name,
            ])
            ->all();
    }
}
