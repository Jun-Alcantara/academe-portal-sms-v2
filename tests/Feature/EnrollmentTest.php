<?php

namespace Tests\Feature;

use App\Enums\SchoolStatus;
use App\Enums\StudentStatus;
use App\Models\FeeItem;
use App\Models\FeeSchedule;
use App\Models\FeeScheduleItem;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\StudentInstallment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpEnrollment;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Enrolling a student who is Pending enrollment, the fees that writes, and
 * cancelling an enrollment made by mistake.
 *
 * Refusals are sent straight at the server, so what is proven is the
 * server's rule and not the screen's.
 */
class EnrollmentTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpEnrollment, SetsUpSchools;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->travelTo('2026-10-25 09:00:00');
    }

    public function test_the_enroll_screen_starts_from_the_application_and_offers_only_this_grade_levels_sections(): void
    {
        $adviser = $this->staffWith($this->schoolReady(), 'Teacher');
        $mabini = $this->section('Mabini', 'Grade 7', $adviser);
        $this->section('Bonifacio', 'Grade 8');
        [$student, $record] = $this->approvedStudent();

        $this->actingAs($this->registrar)
            ->get($this->school->url("students/{$student->id}/years/{$record->id}/enroll"))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/Students/Enroll')
                ->where('record.schoolYear', $this->year->name)
                ->where('record.gradeLevel', 'Grade 7')
                ->where('planId', $this->quarterly->id)
                ->where('sections', fn ($sections) => collect($sections)->pluck('name')->all() === ['Mabini', 'Rizal'])
                ->where('sections.0.adviser', $adviser->name)
                ->where('plans', fn ($plans) => collect($plans)->pluck('name')->all() === ['Cash', 'Quarterly']));

        // A section of another grade level is refused, whatever the screen offered.
        $bonifacio = $this->within($this->school, fn () => $this->school->sections()->where('name', 'Bonifacio')->sole());

        $this->enroll($this->registrar, $student, $record, ['section_id' => $bonifacio->id])
            ->assertSessionHasErrors('section_id');

        $this->enroll($this->registrar, $student, $record, ['section_id' => $mabini->id])
            ->assertSessionHasNoErrors();
    }

    public function test_enrolling_makes_the_student_enrolled_at_once_with_a_history_entry(): void
    {
        [$student, $record] = $this->approvedStudent();

        // Back on the student's Fees tab, where what was just written is.
        $this->enroll($this->registrar, $student, $record)
            ->assertRedirect($this->school->url("students/{$student->id}?tab=fees"));

        $record = $this->fresh($record);

        $this->assertSame(StudentStatus::Enrolled, $record->status);
        $this->assertSame($this->rizal->id, $record->section_id);
        $this->assertSame($this->quarterly->id, $record->payment_plan_id);

        $latest = $record->statusChanges->first();
        $this->assertSame(StudentStatus::PendingEnrollment, $latest->from_status);
        $this->assertSame(StudentStatus::Enrolled, $latest->to_status);
        $this->assertSame('Grade 7 - Rizal, on Quarterly', $latest->note);
        $this->assertSame($this->registrar->id, $latest->changed_by);

        $this->get($this->school->url("students/{$student->id}"))
            ->assertInertia(fn ($page) => $page
                ->where('years.0.status', 'Enrolled')
                ->where('years.0.section', 'Rizal')
                ->where('years.0.paymentStatus', 'Unpaid')
                ->where('years.0.history.0.title', 'Enrolled')
                ->where('years.0.history.0.actor', $this->registrar->name)
                ->has('years.0.history', 2));
    }

    public function test_each_section_says_how_full_it_is_and_a_full_one_still_enrolls(): void
    {
        [$first, $firstRecord] = $this->approvedStudent('Juan');
        $this->within($this->school, fn () => $this->rizal->update(['seats' => 1]));

        $this->enroll($this->registrar, $first, $firstRecord)->assertSessionHasNoErrors();

        [$second, $secondRecord] = $this->approvedStudent('Pedro', email: 'pedro.cruz@example.com');

        $this->actingAs($this->registrar)
            ->get($this->school->url("students/{$second->id}/years/{$secondRecord->id}/enroll"))
            ->assertInertia(fn ($page) => $page
                ->where('sections.0.name', 'Rizal')
                ->where('sections.0.seats', 1)
                ->where('sections.0.taken', 1));

        // Full only warns on the screen. The school decides, so the save goes through.
        $this->enroll($this->registrar, $second, $secondRecord)->assertSessionHasNoErrors();

        $this->assertSame(StudentStatus::Enrolled, $this->fresh($secondRecord)->status);
        $this->assertSame($this->rizal->id, $this->fresh($secondRecord)->section_id);
    }

    public function test_staff_can_change_the_plan_the_parent_picked(): void
    {
        [$student, $record] = $this->approvedStudent();

        $this->enroll($this->registrar, $student, $record, ['payment_plan_id' => $this->cash->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($this->cash->id, $this->fresh($record)->payment_plan_id);
        $this->assertSame(['Books' => 3_000_00, 'Tuition' => 19_000_00], $this->owed($record));
    }

    public function test_without_a_plan_the_enrollment_is_not_saved(): void
    {
        $this->within($this->schoolReady(), fn () => $this->school->update(['admission_parents_pick_plan' => false]));
        [$student, $record] = $this->approvedStudent();

        $this->assertNull($record->payment_plan_id);

        $this->actingAs($this->registrar)
            ->get($this->school->url("students/{$student->id}/years/{$record->id}/enroll"))
            ->assertInertia(fn ($page) => $page->where('planId', null)->where('parentsPickPlan', false));

        $this->enroll($this->registrar, $student, $record, ['payment_plan_id' => null])
            ->assertSessionHasErrors('payment_plan_id');

        $this->assertSame(StudentStatus::PendingEnrollment, $this->fresh($record)->status);
    }

    public function test_a_student_already_enrolled_cannot_be_enrolled_again(): void
    {
        [$student, $record] = $this->approvedStudent();
        $this->enroll($this->registrar, $student, $record)->assertSessionHasNoErrors();

        $this->enroll($this->registrar, $student, $record, ['payment_plan_id' => $this->cash->id])
            ->assertSessionHasErrors('enrollment');

        $this->assertSame($this->quarterly->id, $this->fresh($record)->payment_plan_id);
        $this->assertCount(2, $this->fresh($record)->charges);
    }

    public function test_enrolling_writes_every_fee_with_its_installments_from_the_schedule_of_fees_and_plan(): void
    {
        [$student, $record] = $this->approvedStudent();
        $this->enroll($this->registrar, $student, $record);

        [$books, $tuition] = $this->fresh($record)->charges->all();

        $this->assertSame([3_000_00, 20_000_00], [$books->price_centavos, $tuition->price_centavos]);

        // Books is paid upon enrollment: in full, on the day.
        $this->assertSame([['Due at enrollment', '2026-10-25', 3_000_00]], $this->schedule($books));

        // Tuition is spread over the plan's four payments, on their due dates this year.
        $this->assertSame([
            ['Q1', '2026-06-01', 5_000_00],
            ['Q2', '2026-07-01', 5_000_00],
            ['Q3', '2026-08-01', 5_000_00],
            ['Q4', '2026-09-01', 5_000_00],
        ], $this->schedule($tuition));

        $this->actingAs($this->registrar)
            ->get($this->school->url("students/{$student->id}"))
            ->assertInertia(fn ($page) => $page
                ->where('years.0.paymentStatus', 'Unpaid')
                ->where('years.0.payments.0.name', 'Due at enrollment')
                ->where('years.0.payments.0.amount', 3_000_00)
                ->where('years.0.payments.1.name', 'Q1')
                ->where('years.0.payments.1.amount', 5_000_00)
                ->has('years.0.payments', 5));
    }

    public function test_the_odd_centavos_go_on_the_earliest_payments(): void
    {
        $this->schoolReady();
        $monthly = $this->plan($this->school, $this->year, 'Thirds', ['June', 'July', 'August']);
        $this->price($this->school, $this->year, $this->level($this->school, 'Grade 7'), $monthly, 10_000_00);
        [$student, $record] = $this->approvedStudent();

        $this->enroll($this->registrar, $student, $record, ['payment_plan_id' => $monthly->id])->assertSessionHasNoErrors();

        $tuition = $this->fresh($record)->charges->firstWhere('name', 'Tuition');

        $this->assertSame([3_333_34, 3_333_33, 3_333_33], $tuition->installments->pluck('amount_centavos')->all());
    }

    public function test_two_students_on_different_plans_get_each_plans_own_prices_and_installments(): void
    {
        [$juan, $juanRecord] = $this->approvedStudent('Juan');
        [$ana, $anaRecord] = $this->approvedStudent('Ana', $this->cash, 'ana.parent@example.com');

        $this->enroll($this->registrar, $juan, $juanRecord, ['payment_plan_id' => $this->quarterly->id]);
        $this->enroll($this->registrar, $ana, $anaRecord, ['payment_plan_id' => $this->cash->id]);

        $this->assertSame(20_000_00, $this->owed($juanRecord)['Tuition']);
        $this->assertSame(19_000_00, $this->owed($anaRecord)['Tuition']);
        $this->assertCount(4, $this->fresh($juanRecord)->charges->firstWhere('name', 'Tuition')->installments);
        $this->assertCount(1, $this->fresh($anaRecord)->charges->firstWhere('name', 'Tuition')->installments);
    }

    public function test_a_thing_that_comes_in_sizes_is_charged_at_the_size_picked(): void
    {
        $this->schoolReady();
        [$small, $medium] = $this->uniform(['Small' => 500_00, 'Medium' => 550_00]);
        $uniformId = $small->fee_item_id;

        // The parent picked Small on the form; staff start there, and may change it.
        [$student, $record] = $this->approvedStudent(sizes: [$uniformId => $small->fee_item_option_id]);

        $this->actingAs($this->registrar)
            ->get($this->school->url("students/{$student->id}/years/{$record->id}/enroll"))
            ->assertInertia(fn ($page) => $page
                ->where("sizes.{$this->quarterly->id}.0.name", 'Uniform')
                ->where("sizes.{$this->quarterly->id}.0.options.1.price", 550_00)
                ->where("parentSizes.{$uniformId}", $small->fee_item_option_id));

        $this->enroll($this->registrar, $student, $record, ['sizes' => []])
            ->assertSessionHasErrors("sizes.{$uniformId}");

        $this->enroll($this->registrar, $student, $record, ['sizes' => [$uniformId => $medium->fee_item_option_id]])
            ->assertSessionHasNoErrors();

        $this->assertSame(550_00, $this->owed($record)['Uniform (Medium)']);
        $this->assertArrayNotHasKey('Uniform (Small)', $this->owed($record));
    }

    public function test_cancelling_an_enrollment_puts_the_student_back_to_pending_and_removes_the_years_fees(): void
    {
        [$student, $record] = $this->approvedStudent();
        $this->enroll($this->registrar, $student, $record);

        $url = $this->school->url("students/{$student->id}/years/{$record->id}/cancel");

        $this->actingAs($this->registrar)->post($url, ['reason' => ''])->assertSessionHasErrors('reason');

        $this->actingAs($this->registrar)
            ->post($url, ['reason' => 'Wrong section.'])
            ->assertRedirect($this->school->url("students/{$student->id}"))
            ->assertSessionHasNoErrors();

        $record = $this->fresh($record);

        $this->assertSame(StudentStatus::PendingEnrollment, $record->status);
        $this->assertNull($record->section_id);
        $this->assertCount(0, $record->charges);
        $this->assertSame(0, $this->within($this->school, fn () => StudentInstallment::query()->count()));

        $cancelled = $record->statusChanges->first();
        $this->assertSame(StudentStatus::Enrolled, $cancelled->from_status);
        $this->assertSame('Wrong section.', $cancelled->reason);
        $this->assertSame($this->registrar->id, $cancelled->changed_by);
        $this->assertCount(3, $record->statusChanges);

        // The student and their number stay, and they can be enrolled again.
        $this->assertSame($student->student_number, $student->fresh()->student_number);
        $this->enroll($this->registrar, $student, $record)->assertSessionHasNoErrors();
        $this->assertSame(StudentStatus::Enrolled, $this->fresh($record)->status);
    }

    public function test_an_enrollment_with_a_payment_against_it_cannot_be_cancelled(): void
    {
        [$student, $record] = $this->approvedStudent();
        $this->enroll($this->registrar, $student, $record);

        // Nothing records payments yet; this is where they will be written.
        $this->within($this->school, fn () => StudentInstallment::query()->first()->update(['paid_centavos' => 1_000_00]));

        $this->actingAs($this->registrar)
            ->post($this->school->url("students/{$student->id}/years/{$record->id}/cancel"), ['reason' => 'Mistake.'])
            ->assertSessionHasErrors('enrollment');

        $this->assertSame(StudentStatus::Enrolled, $this->fresh($record)->status);
    }

    public function test_staff_without_enroll_students_cannot_enroll_or_cancel(): void
    {
        [$student, $record] = $this->approvedStudent();
        $teacher = $this->staffWith($this->school, 'Teacher');

        $this->actingAs($teacher)
            ->get($this->school->url("students/{$student->id}/years/{$record->id}/enroll"))
            ->assertRedirect($this->school->url());

        $this->enroll($teacher, $student, $record)->assertForbidden();
        $this->assertSame(StudentStatus::PendingEnrollment, $this->fresh($record)->status);

        $this->enroll($this->registrar, $student, $record);

        $this->actingAs($teacher)
            ->post($this->school->url("students/{$student->id}/years/{$record->id}/cancel"), ['reason' => 'No.'])
            ->assertForbidden();

        $this->assertSame(StudentStatus::Enrolled, $this->fresh($record)->status);
    }

    public function test_a_record_is_only_reached_through_its_own_student_and_school(): void
    {
        [$juan, $juanRecord] = $this->approvedStudent('Juan');
        [$ana] = $this->approvedStudent('Ana', email: 'ana.parent@example.com');

        // Ana's address with Juan's record finds nothing.
        $this->enroll($this->registrar, $ana, $juanRecord)->assertNotFound();

        $second = $this->school(['subdomain' => 'bnhs', 'status' => SchoolStatus::Active]);
        $this->within($second, fn () => SchoolYear::factory()->create(['school_id' => $second->id, 'status' => 'active']));
        $secondAdmin = $this->admin($second);

        $this->actingAs($secondAdmin)
            ->post($second->url("students/{$juan->id}/years/{$juanRecord->id}/enroll"), [
                'section_id' => $this->rizal->id,
                'payment_plan_id' => $this->quarterly->id,
            ])
            ->assertNotFound();

        $this->assertSame(StudentStatus::PendingEnrollment, $this->within($this->school, fn () => $juanRecord->fresh()->status));
    }

    public function test_a_section_with_students_in_it_cannot_be_removed_from_the_sections_screen(): void
    {
        [$student, $record] = $this->approvedStudent();
        $this->enroll($this->registrar, $student, $record);
        $admin = $this->admin($this->school);

        $this->actingAs($admin)
            ->post($this->school->url("sections/{$this->year->id}"), $this->sectionsPayload($this->school, $this->year->id, []))
            ->assertSessionHasErrors('sections');

        $this->assertNotNull($this->within($this->school, fn () => $this->rizal->fresh()));
    }

    public function test_a_fee_item_a_student_is_charged_for_is_hidden_rather_than_deleted(): void
    {
        [$student, $record] = $this->approvedStudent();
        $this->enroll($this->registrar, $student, $record);
        $admin = $this->admin($this->school);
        $books = $this->within($this->school, fn () => FeeItem::query()->where('name', 'Books')->sole());

        $items = $this->actingAs($admin)->get($this->school->url('fees/items'))->inertiaProps('items');

        // The warning counts the student beside the price lists.
        $this->assertContains(
            ['label' => 'student', 'count' => 1],
            collect($items)->firstWhere('name', 'Books')['dependants'],
        );

        $this->actingAs($admin)->post($this->school->url("fees/items/{$books->id}/remove"));

        $this->assertNotNull($this->within($this->school, fn () => $books->fresh()?->hidden_at));
        $this->assertSame(3_000_00, $this->owed($record)['Books']);
    }

    /** Sets the school up without a student yet, for tests that add to it first. */
    private function schoolReady(): School
    {
        if (! isset($this->school)) {
            $this->enrollmentSchool();
        }

        return $this->school;
    }

    /**
     * A uniform in sizes on Grade 7's list, priced on Quarterly.
     *
     * @param  array<string, int>  $sizes
     * @return list<FeeScheduleItem>
     */
    private function uniform(array $sizes): array
    {
        return $this->within($this->school, function () use ($sizes) {
            $uniform = FeeItem::query()->create(['school_id' => $this->school->id, 'name' => 'Uniform']);
            $schedule = FeeSchedule::query()
                ->where('school_year_id', $this->year->id)
                ->where('grade_level_id', $this->level($this->school, 'Grade 7')->id)
                ->sole();

            $rows = [];

            foreach (array_keys($sizes) as $position => $name) {
                $option = $uniform->options()->create(['school_id' => $this->school->id, 'name' => $name, 'price_centavos' => $sizes[$name], 'position' => $position]);
                $row = $schedule->items()->create(['school_id' => $this->school->id, 'fee_item_id' => $uniform->id, 'fee_item_option_id' => $option->id]);
                $row->prices()->create(['school_id' => $this->school->id, 'payment_plan_id' => $this->quarterly->id, 'price_centavos' => $sizes[$name]]);
                $rows[] = $row;
            }

            return $rows;
        });
    }

    /**
     * @return list<array{0: string, 1: string, 2: int}>
     */
    private function schedule($charge): array
    {
        return $charge->installments
            ->map(fn (StudentInstallment $installment) => [$installment->name, $installment->due_on->toDateString(), $installment->amount_centavos])
            ->all();
    }
}
