<?php

namespace Tests\Concerns;

use App\Enums\DiscountKind;
use App\Enums\Permission;
use App\Models\Application;
use App\Models\DiscountType;
use App\Models\FeeItem;
use App\Models\PaymentPlan;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentYear;
use App\Models\User;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;

/**
 * A school taking applications with a student approved and waiting to be
 * enrolled: the starting point for every enrollment test.
 *
 * The student arrives the way a real one does, sent through the public form
 * and approved by a registrar, so the yearly record they start on is the
 * one approving makes. Fees are set up with factories (see SetsUpAdmission).
 *
 * Grade 7 in the running year costs:
 * - Cash (one payment): Tuition ₱19,000, Books ₱3,000 due at enrollment.
 * - Quarterly (four payments): Tuition ₱20,000, Books ₱3,000 due at enrollment.
 *
 * Use with SetsUpSchools and SetsUpAdmission.
 */
trait SetsUpEnrollment
{
    private School $school;

    private SchoolYear $year;

    private PaymentPlan $cash;

    private PaymentPlan $quarterly;

    private User $registrar;

    private Section $rizal;

    /**
     * @param  array<string, mixed>  $answers  more answers to send, such as an uploaded document
     * @param  array<int, int>  $sizes  fee item id to the size the parent picks
     * @return array{0: Student, 1: StudentYear}
     */
    private function approvedStudent(string $firstName = 'Juan', ?PaymentPlan $plan = null, string $email = 'maria.santos@example.com', array $answers = [], array $sizes = []): array
    {
        if (! isset($this->school)) {
            $this->enrollmentSchool();
        }

        auth()->logout();

        $this->post($this->school->url('online-admission'), $this->application(
            $this->school,
            $this->year,
            $plan ?? $this->quarterly,
            ['fn' => $firstName, 'guardian_email' => $email, ...$answers],
        ) + ['sizes' => $sizes])->assertSessionHasNoErrors();

        $application = $this->within($this->school, fn () => Application::query()->latest('id')->firstOrFail());

        $this->actingAs($this->registrar)
            ->post($this->school->url("applicants/{$application->id}/approve"))
            ->assertRedirect();

        return $this->within($this->school, function () use ($application) {
            $student = Student::query()->where('application_id', $application->id)->firstOrFail();

            return [$student, $student->years()->sole()];
        });
    }

    private function enrollmentSchool(): void
    {
        [$school] = $this->admissionSchool();
        $this->school = $school;
        $this->year = $this->runningYear($school);

        $this->cash = $this->plan($school, $this->year, 'Cash');
        $this->quarterly = $this->plan($school, $this->year, 'Quarterly', ['Q1', 'Q2', 'Q3', 'Q4']);

        $grade7 = $this->level($school, 'Grade 7');

        foreach ($this->within($school, fn () => $school->gradeLevels()->inUse()->get()) as $level) {
            $this->price($school, $this->year, $level, $this->cash, $level->is($grade7) ? 19_000_00 : 10_000_00);
            $this->price($school, $this->year, $level, $this->quarterly, $level->is($grade7) ? 20_000_00 : 11_000_00);
            $this->price($school, $this->year, $level, $this->cash, 3_000_00, 'Books', true);
            $this->price($school, $this->year, $level, $this->quarterly, 3_000_00, 'Books', true);
        }

        $this->openAdmission($school, $this->year);
        $this->registrar = $this->staffWith($school, 'Registrar');
        $this->rizal = $this->section('Rizal', 'Grade 7');
    }

    private function section(string $name, string $gradeLevel, ?User $adviser = null): Section
    {
        return $this->within($this->school, fn () => Section::factory()->create([
            'school_id' => $this->school->id,
            'school_year_id' => $this->year->id,
            'grade_level_id' => $this->level($this->school, $gradeLevel)->id,
            'name' => $name,
            'adviser_id' => $adviser?->id,
        ]));
    }

    /**
     * A discount type of the school, coming off the fee items named.
     *
     * @param  list<string>  $feeItems
     */
    private function discountType(string $name, DiscountKind $kind, int $amount, array $feeItems = ['Tuition']): DiscountType
    {
        return $this->within($this->school, function () use ($name, $kind, $amount, $feeItems) {
            $type = DiscountType::factory()->create([
                'school_id' => $this->school->id,
                'name' => $name,
                'kind' => $kind,
                'amount' => $amount,
                'position' => $this->school->discountTypes()->count(),
            ]);

            $type->feeItems()->sync(FeeItem::query()->where('school_id', $this->school->id)->whereIn('name', $feeItems)->pluck('id'));

            return $type;
        });
    }

    /**
     * A staff member who can enroll and give discounts, as the ready-made
     * roles split the two between Registrar and Cashier.
     */
    private function enrollerWithDiscounts(): User
    {
        setPermissionsTeamId($this->school->id);
        $role = Role::create(['name' => 'Enrollment officer', 'guard_name' => 'web', 'school_id' => $this->school->id]);
        $role->syncPermissions([Permission::EnrollStudents->value, Permission::GiveDiscounts->value]);

        return $this->staffWith($this->school, 'Enrollment officer');
    }

    /**
     * @param  array<string, mixed>  $input
     */
    private function enroll(User $staff, Student $student, StudentYear $record, array $input = []): TestResponse
    {
        return $this->actingAs($staff)->post(
            $this->school->url("students/{$student->id}/years/{$record->id}/enroll"),
            $input + ['section_id' => $this->rizal->id, 'payment_plan_id' => $this->quarterly->id],
        );
    }

    private function fresh(StudentYear $record): StudentYear
    {
        return $this->within($this->school, fn () => $record->fresh(['charges.installments', 'statusChanges']));
    }

    /**
     * What a charge still owes, by its label.
     *
     * @return array<string, int>
     */
    private function owed(StudentYear $record): array
    {
        return $this->fresh($record)->charges
            ->mapWithKeys(fn ($charge) => [$charge->label() => $charge->installments->sum('amount_centavos')])
            ->all();
    }
}
