<?php

namespace App\Http\Controllers\School;

use App\Enrollment\CancelEnrollment;
use App\Enrollment\EnrollmentChoices;
use App\Enrollment\EnrollStudent;
use App\Enums\Permission;
use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\Enrollment\CancelEnrollmentRequest;
use App\Http\Requests\School\Enrollment\EnrollStudentRequest;
use App\Models\DiscountType;
use App\Models\FeeScheduleItem;
use App\Models\PaymentPlan;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentYear;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Enrolling a student who is Pending enrollment, and cancelling an
 * enrollment made by mistake. Both behind Enroll students; the work itself
 * is EnrollStudent's and CancelEnrollment's.
 *
 * The enroll screen starts from what the application said: its school
 * year and grade level, which are fixed, and the parent's plan, which
 * staff may change. Staff pick the section.
 */
class EnrollmentController extends Controller
{
    public function __construct(private readonly EnrollmentChoices $choices) {}

    public function create(Request $request, Student $student, StudentYear $year): Response|RedirectResponse
    {
        $school = app(CurrentSchool::class)->getOrFail();

        if ($year->status !== StudentStatus::PendingEnrollment || ! $year->schoolYear->allowsChanges()) {
            return redirect()->route('school.students.show', $student);
        }

        $planIds = $this->choices->planIds($school, $year);
        $plans = $school->paymentPlans()->whereKey($planIds)->get();
        $rows = $this->choices->rows($year);
        $canGiveDiscounts = $request->user()->can(Permission::GiveDiscounts->value);

        return Inertia::render('School/Students/Enroll', [
            'student' => ['name' => $student->fullName(), 'number' => $student->student_number],
            'record' => ['schoolYear' => $year->schoolYear->name, 'gradeLevel' => $year->gradeLevel->name],
            'sections' => $this->choices->sections($year)
                ->map(fn (Section $section) => [
                    'id' => $section->id,
                    'name' => $section->name,
                    'adviser' => $section->adviser?->name,
                    'seats' => $section->seats,
                    'taken' => $section->student_years_count,
                ])
                ->values(),
            'plans' => $plans->map(fn (PaymentPlan $plan) => ['id' => $plan->id, 'name' => $plan->name])->values(),
            // The parent's pick, while it is still one staff could choose.
            'planId' => in_array((int) $year->payment_plan_id, $planIds, true) ? (int) $year->payment_plan_id : null,
            'parentsPickPlan' => $school->admission_parents_pick_plan,
            'sizes' => (object) $plans->mapWithKeys(fn (PaymentPlan $plan) => [$plan->id => $this->sizes($rows, $plan)])->all(),
            // The sizes the parent picked on the form, by fee item id: where each size starts.
            'parentSizes' => (object) ($student->application?->sizes ?? []),
            'discounts' => $canGiveDiscounts
                ? $school->discountTypes()->get()
                    ->map(fn (DiscountType $type) => [
                        'id' => $type->id,
                        'name' => $type->name,
                        'kind' => $type->kind->value,
                        'amount' => $type->amount,
                    ])
                    ->values()
                : [],
            'allowsMultipleDiscounts' => $school->allows_multiple_discounts,
            'canGiveDiscounts' => $canGiveDiscounts,
            'saveUrl' => route('school.students.enroll.store', ['student' => $student, 'year' => $year]),
            'studentUrl' => route('school.students.show', $student),
            'listUrl' => route('school.students'),
            'logoutUrl' => route('school.logout'),
        ]);
    }

    public function store(EnrollStudentRequest $request, Student $student, StudentYear $year, EnrollStudent $enroller): RedirectResponse
    {
        $record = $enroller->enroll(app(CurrentSchool::class)->getOrFail(), $year, $request->validated(), $request->user());

        return redirect()->route('school.students.show', ['student' => $student, 'tab' => 'fees'])
            ->with('status', "{$student->fullName()} is enrolled in {$record->schoolYear->name}. Their fees are below.");
    }

    public function cancel(CancelEnrollmentRequest $request, Student $student, StudentYear $year, CancelEnrollment $canceller): RedirectResponse
    {
        $canceller->cancel($year, $request->validated('reason'), $request->user());

        return redirect()->route('school.students.show', $student)
            ->with('status', "The enrollment is cancelled. {$student->fullName()} is back to Pending enrollment.");
    }

    /**
     * The things that come in sizes on one plan, each with its priced sizes.
     *
     * @param  Collection<int, FeeScheduleItem>  $rows
     * @return list<array{feeItemId: int, name: string, options: list<array{id: int, name: string, price: int}>}>
     */
    private function sizes(Collection $rows, PaymentPlan $plan): array
    {
        $groups = [];

        foreach ($this->choices->sizes($rows, $plan->id) as $feeItemId => $sized) {
            $groups[] = [
                'feeItemId' => $feeItemId,
                'name' => $sized[0]->feeItem->name,
                'options' => array_map(fn (FeeScheduleItem $row) => [
                    'id' => $row->fee_item_option_id,
                    'name' => $row->feeItemOption->name,
                    'price' => $this->choices->priceOn($row, $plan->id),
                ], $sized),
            ];
        }

        return $groups;
    }
}
