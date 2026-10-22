<?php

namespace Tests\Concerns;

use App\Enums\SetupStep;
use App\Models\FeeItem;
use App\Models\FeeSchedule;
use App\Models\FeeScheduleItem;
use App\Models\GradeLevel;
use App\Models\PaymentPlan;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\User;

/**
 * A school that has finished setup, with the fee setup admission depends on:
 * payment plans with dated payments, and prices for grade levels.
 *
 * Fee rows are written with factories rather than through the fee screens,
 * because these tests are about admission, and the fee screens have tests
 * of their own.
 *
 * Use with SetsUpSchools.
 */
trait SetsUpAdmission
{
    /**
     * @return array{0: School, 1: User}
     */
    private function admissionSchool(): array
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);

        $this->actingAs($admin)->post($school->url('setup/finish'));

        return [$school->fresh(), $admin];
    }

    private function runningYear(School $school): SchoolYear
    {
        return $this->within($school, fn () => $school->activeSchoolYear()->firstOrFail());
    }

    private function upcomingYear(School $school): SchoolYear
    {
        return $this->within($school, fn () => SchoolYear::factory()->create([
            'school_id' => $school->id,
            'name' => '2027-2028',
            'starts_on' => '2027-06-01',
            'ends_on' => '2028-03-31',
        ]));
    }

    private function level(School $school, string $name): GradeLevel
    {
        return $this->within($school, fn () => $school->gradeLevels()->where('name', $name)->firstOrFail());
    }

    /**
     * A plan with its payments, each dated in the year unless told not to be.
     *
     * @param  list<string>  $payments
     */
    private function plan(School $school, SchoolYear $year, string $name, array $payments = ['Full payment'], bool $dated = true): PaymentPlan
    {
        return $this->within($school, function () use ($school, $year, $name, $payments, $dated) {
            $plan = PaymentPlan::factory()->create(['school_id' => $school->id, 'name' => $name]);

            foreach ($payments as $position => $paymentName) {
                $payment = $plan->payments()->create([
                    'school_id' => $school->id,
                    'name' => $paymentName,
                    'position' => $position,
                ]);

                if ($dated) {
                    $year->planPayments()->create([
                        'school_id' => $school->id,
                        'plan_payment_id' => $payment->id,
                        'due_on' => $year->starts_on->copy()->addMonths($position)->toDateString(),
                    ]);
                }
            }

            return $plan;
        });
    }

    /** One price for a grade level on a plan, in the year. */
    private function price(
        School $school,
        SchoolYear $year,
        GradeLevel $level,
        PaymentPlan $plan,
        int $centavos = 1900000,
        string $item = 'Tuition',
        bool $upfront = false,
    ): void {
        $this->within($school, function () use ($school, $year, $level, $plan, $centavos, $item, $upfront) {
            $feeItem = FeeItem::query()->firstOrCreate(['school_id' => $school->id, 'name' => $item]);

            $schedule = FeeSchedule::query()->firstOrCreate([
                'school_id' => $school->id,
                'school_year_id' => $year->id,
                'grade_level_id' => $level->id,
            ]);

            $row = FeeScheduleItem::query()->firstOrCreate(
                ['school_id' => $school->id, 'fee_schedule_id' => $schedule->id, 'fee_item_id' => $feeItem->id, 'fee_item_option_id' => null],
                ['paid_upon_enrollment' => $upfront],
            );

            $row->prices()->create([
                'school_id' => $school->id,
                'payment_plan_id' => $plan->id,
                'price_centavos' => $centavos,
            ]);
        });
    }

    /**
     * Every grade level in use priced on a dated Cash plan: a year that can
     * take applications.
     */
    private function completeYear(School $school, SchoolYear $year, string $planName = 'Cash'): PaymentPlan
    {
        $plan = $this->plan($school, $year, $planName);

        foreach ($this->within($school, fn () => $school->gradeLevels()->inUse()->get()) as $level) {
            $this->price($school, $year, $level, $plan);
        }

        return $plan;
    }

    private function openAdmission(School $school, SchoolYear $year): void
    {
        $this->within($school, fn () => $year->update(['admission_open' => true]));
    }

    /**
     * A complete, valid application for Grade 7, as the form sends it.
     *
     * @param  array<string, mixed>  $answers  answers to change or add
     * @return array{answers: array<string, mixed>, payment_plan_id: int|null}
     */
    private function application(School $school, SchoolYear $year, ?PaymentPlan $plan, array $answers = [], string $gradeLevel = 'Grade 7'): array
    {
        $level = $this->level($school, $gradeLevel);

        return [
            'answers' => $answers + [
                'academic_year_id' => $year->id,
                'education_level_id' => $level->level_category_id,
                'program_id' => $level->id,
                'student_type' => 'new',
                'guardian_fn' => 'Maria',
                'guardian_ln' => 'Santos',
                'guardian_email' => 'maria.santos@example.com',
                'fn' => 'Juan',
                'ln' => 'Santos',
                'gender' => 'Male',
                'birthdate' => '2014-05-17',
            ],
            'payment_plan_id' => $plan?->id,
        ];
    }
}
