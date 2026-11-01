<?php

namespace Tests\Feature;

use App\Enums\SchoolYearStatus;
use App\Enums\StudentStatus;
use App\Models\BulkCharge;
use App\Models\FeeItem;
use App\Models\FeeItemOption;
use App\Models\GradeLevel;
use App\Models\LevelCategory;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentCharge;
use App\Models\StudentInstallment;
use App\Models\StudentYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpEnrollment;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Bulk charges (SV-045): one charge given to many students of a school year
 * at once, such as a field trip, checked student by student before it is
 * applied, and opened again later to add students who enrolled since.
 *
 * Enrolled in the running year: Ana in Grade 7 Rizal, Ben in Grade 7
 * Bonifacio, Carlo in Grade 8 Mabini. Dana is in Grade 7 Rizal but still
 * waiting to be enrolled.
 */
class BulkChargesTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpEnrollment, SetsUpSchools;

    private User $cashier;

    private FeeItem $fieldTrip;

    private Section $bonifacio;

    private Section $mabini;

    private StudentYear $ana;

    private StudentYear $ben;

    private StudentYear $carlo;

    private StudentYear $dana;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enrollmentSchool();
        $this->cashier = $this->staffWith($this->school, 'Cashier');
        $this->bonifacio = $this->section('Bonifacio', 'Grade 7');
        $this->mabini = $this->section('Mabini', 'Grade 8');
        $this->fieldTrip = $this->within($this->school, fn () => FeeItem::query()->create(['school_id' => $this->school->id, 'name' => 'Field trip']));

        $this->ana = $this->student('Ana', $this->rizal);
        $this->ben = $this->student('Ben', $this->bonifacio);
        $this->carlo = $this->student('Carlo', $this->mabini);
        $this->dana = $this->student('Dana', $this->rizal, StudentStatus::PendingEnrollment);
    }

    /** A student of the running year in a section, Enrolled unless told otherwise. */
    private function student(string $firstName, Section $section, StudentStatus $status = StudentStatus::Enrolled, ?SchoolYear $year = null): StudentYear
    {
        return $this->within($this->school, function () use ($firstName, $section, $status, $year) {
            $student = Student::factory()->create([
                'school_year_id' => $this->year->id,
                'first_name' => $firstName,
                'last_name' => 'Cruz',
            ]);

            return StudentYear::factory()->create([
                'student_id' => $student->id,
                'school_year_id' => ($year ?? $this->year)->id,
                'grade_level_id' => $section->grade_level_id,
                'section_id' => $section->id,
                'status' => $status,
            ]);
        });
    }

    /**
     * @param  list<StudentYear>  $students
     * @param  array<string, mixed>  $overrides
     */
    private function apply(array $students, string $type = BulkCharge::FOR_SCHOOL, array $targetIds = [], array $overrides = [], ?User $by = null): TestResponse
    {
        return $this->actingAs($by ?? $this->cashier)->post($this->school->url('payments/bulk-charges'), [
            'school_year_id' => $this->year->id,
            'fee_item_id' => $this->fieldTrip->id,
            'fee_item_option_id' => null,
            'amount' => 1_500_00,
            'due_on' => today()->addWeek()->toDateString(),
            'target_type' => $type,
            'target_ids' => $targetIds,
            'student_year_ids' => array_map(fn (StudentYear $record) => $record->id, $students),
            ...$overrides,
        ]);
    }

    /** @param  list<StudentYear>  $students */
    private function addTo(BulkCharge $bulk, array $students): TestResponse
    {
        return $this->actingAs($this->cashier)->post($this->school->url("payments/bulk-charges/{$bulk->id}/students"), [
            'student_year_ids' => array_map(fn (StudentYear $record) => $record->id, $students),
        ]);
    }

    private function lastBulkCharge(): BulkCharge
    {
        return $this->within($this->school, fn () => BulkCharge::query()->latest('id')->firstOrFail());
    }

    private function bulkCount(): int
    {
        return $this->within($this->school, fn () => BulkCharge::query()->count());
    }

    /**
     * First names of the students holding a charge from the bulk charge,
     * removed ones included, A to Z.
     *
     * @return list<string>
     */
    private function chargedNames(BulkCharge $bulk): array
    {
        return $this->within($this->school, fn () => StudentCharge::query()
            ->where('bulk_charge_id', $bulk->id)
            ->with('studentYear.student')
            ->get()
            ->map(fn (StudentCharge $charge) => $charge->studentYear->student->first_name)
            ->sort()
            ->values()
            ->all());
    }

    /**
     * The bulk charge's page, as state by first name.
     *
     * @return array<string, string>
     */
    private function states(BulkCharge $bulk): array
    {
        return collect($this->actingAs($this->cashier)->get($this->school->url("payments/bulk-charges/{$bulk->id}"))->assertOk()->inertiaProps('students'))
            ->mapWithKeys(fn (array $row) => [explode(', ', $row['name'])[1] ?? $row['name'] => $row['state']])
            ->all();
    }

    private function closeYear(): void
    {
        $this->within($this->school, fn () => $this->year->update(['status' => SchoolYearStatus::Closed]));
    }

    public function test_the_create_page_offers_only_students_enrolled_in_a_year_still_open(): void
    {
        $closed = $this->within($this->school, fn () => SchoolYear::factory()->create([
            'school_id' => $this->school->id,
            'name' => '2025-2026',
            'starts_on' => '2025-06-01',
            'ends_on' => '2026-03-31',
            'status' => SchoolYearStatus::Closed,
        ]));
        $this->student('Old', $this->rizal, StudentStatus::Enrolled, $closed);

        $page = $this->actingAs($this->cashier)->get($this->school->url('payments/bulk-charges/create'))->assertOk()->inertiaProps();

        $this->assertSame([$this->year->id], array_column($page['years'], 'id'));
        $this->assertEqualsCanonicalizing(
            [$this->ana->id, $this->ben->id, $this->carlo->id],
            array_column($page['students'], 'id'),
        );
    }

    public function test_a_whole_school_bulk_charge_charges_only_the_students_left_ticked(): void
    {
        // Ben was unticked on the list.
        $this->apply([$this->ana, $this->carlo])->assertSessionHasNoErrors();

        $bulk = $this->lastBulkCharge();
        $this->assertSame(['Ana', 'Carlo'], $this->chargedNames($bulk));
        $this->assertSame('Field trip charged to 2 students.', session('status'));

        $charge = $this->within($this->school, fn () => StudentCharge::query()->where('student_year_id', $this->ana->id)->where('bulk_charge_id', $bulk->id)->with('installments')->sole());
        $this->assertTrue($charge->is_extra);
        $this->assertSame(1_500_00, $charge->price_centavos);
        $this->assertSame(1_500_00, $charge->installments->sole()->amount_centavos);
        $this->assertSame(today()->addWeek()->toDateString(), $charge->installments->sole()->due_on->toDateString());
        $this->assertSame(StudentInstallment::EXTRA_POSITION, $charge->installments->sole()->position);
        $this->assertSame($this->cashier->id, $charge->added_by);
    }

    public function test_a_grade_level_bulk_charge_reaches_only_that_grade_level(): void
    {
        $grade7 = $this->rizal->grade_level_id;

        // Carlo is in Grade 8, so the list was out of date: nothing is charged.
        $this->apply([$this->ana, $this->carlo], BulkCharge::FOR_GRADE_LEVELS, [$grade7])->assertSessionHasErrors('students');
        $this->assertSame(0, $this->bulkCount());

        $this->apply([$this->ana, $this->ben], BulkCharge::FOR_GRADE_LEVELS, [$grade7])->assertSessionHasNoErrors();

        $bulk = $this->lastBulkCharge();
        $this->assertSame(['Ana', 'Ben'], $this->chargedNames($bulk));
        $this->assertSame([$grade7], $bulk->target_ids);
    }

    public function test_a_section_bulk_charge_reaches_only_those_sections(): void
    {
        $this->apply([$this->ana, $this->ben], BulkCharge::FOR_SECTIONS, [$this->rizal->id])->assertSessionHasErrors('students');
        $this->assertSame(0, $this->bulkCount());

        $this->apply([$this->ana, $this->carlo], BulkCharge::FOR_SECTIONS, [$this->rizal->id, $this->mabini->id])->assertSessionHasNoErrors();

        $this->assertSame(['Ana', 'Carlo'], $this->chargedNames($this->lastBulkCharge()));
        $this->assertSame('Grade 7 · Rizal, Grade 8 · Mabini', $this->actingAs($this->cashier)
            ->get($this->school->url('payments/bulk-charges'))
            ->inertiaProps('bulkCharges')[0]['target']);
    }

    public function test_students_not_enrolled_in_the_year_cannot_be_charged(): void
    {
        $upcoming = $this->upcomingYear($this->school);
        $nextYear = $this->student('Ella', $this->rizal, StudentStatus::Enrolled, $upcoming);

        // Dana is still waiting to be enrolled.
        $this->apply([$this->ana, $this->dana])->assertSessionHasErrors('students');
        // Ella is enrolled, but in another school year.
        $this->apply([$this->ana, $nextYear])->assertSessionHasErrors('students');
        $this->apply([])->assertSessionHasErrors('student_year_ids');

        $this->assertSame(0, $this->bulkCount());
    }

    public function test_an_item_with_sizes_takes_one_of_its_own_sizes(): void
    {
        [$uniform, $medium] = $this->within($this->school, function () {
            $uniform = FeeItem::query()->create(['school_id' => $this->school->id, 'name' => 'Uniform']);
            $medium = FeeItemOption::factory()->create(['school_id' => $this->school->id, 'fee_item_id' => $uniform->id]);

            return [$uniform, $medium];
        });

        $this->apply([$this->ana], overrides: ['fee_item_id' => $uniform->id])->assertSessionHasErrors('fee_item_option_id');
        $this->apply([$this->ana], overrides: ['fee_item_id' => $uniform->id, 'fee_item_option_id' => $medium->id])->assertSessionHasNoErrors();

        $this->assertSame('Uniform (Medium)', $this->lastBulkCharge()->label());
    }

    public function test_opening_a_bulk_charge_again_adds_late_enrollees_and_never_charges_anyone_twice(): void
    {
        $grade7 = $this->rizal->grade_level_id;
        $this->apply([$this->ana], BulkCharge::FOR_GRADE_LEVELS, [$grade7])->assertSessionHasNoErrors();
        $bulk = $this->lastBulkCharge();

        // Dana enrolls after the bulk charge was applied.
        $this->within($this->school, fn () => $this->dana->update(['status' => StudentStatus::Enrolled]));

        $this->assertSame(['Ana' => 'charged', 'Ben' => 'not_charged', 'Dana' => 'not_charged'], $this->states($bulk));

        $this->addTo($bulk, [$this->dana])->assertSessionHasNoErrors();
        $this->assertSame('Field trip charged to 1 more student.', session('status'));
        $this->assertSame(['Ana', 'Dana'], $this->chargedNames($bulk));

        // Ana already has it; Carlo is not in Grade 7. Neither is charged, and nor is Ben alongside them.
        $this->addTo($bulk, [$this->ben, $this->ana])->assertSessionHasErrors('students');
        $this->addTo($bulk, [$this->ben, $this->carlo])->assertSessionHasErrors('students');
        $this->assertSame(['Ana', 'Dana'], $this->chargedNames($bulk));
    }

    public function test_removing_one_students_share_leaves_the_others_and_it_cannot_be_charged_again(): void
    {
        $this->apply([$this->ana, $this->ben])->assertSessionHasNoErrors();
        $bulk = $this->lastBulkCharge();
        $anasShare = $this->within($this->school, fn () => StudentCharge::query()->where('bulk_charge_id', $bulk->id)->where('student_year_id', $this->ana->id)->sole());

        $this->actingAs($this->cashier)
            ->post($this->school->url("payments/charges/{$this->ana->student_id}/{$anasShare->id}/remove"), ['reason' => 'Not joining the trip.'])
            ->assertSessionHasNoErrors();

        $this->assertSame(['Ben' => 'charged', 'Ana' => 'removed', 'Carlo' => 'not_charged'], $this->states($bulk));
        $this->assertSame(['Ana' => 0, 'Ben' => 1_500_00], $this->within($this->school, fn () => StudentCharge::query()
            ->where('bulk_charge_id', $bulk->id)
            ->with(['installments', 'studentYear.student'])
            ->get()
            ->mapWithKeys(fn (StudentCharge $charge) => [$charge->studentYear->student->first_name => $charge->installments->sum('amount_centavos')])
            ->sortKeys()
            ->all()));
        $this->assertSame(1, $this->actingAs($this->cashier)->get($this->school->url('payments/bulk-charges'))->inertiaProps('bulkCharges')[0]['charged']);

        // A removed share still counts as had.
        $this->addTo($bulk, [$this->ana])->assertSessionHasErrors('students');
        $this->assertSame(['Ana', 'Ben'], $this->chargedNames($bulk));
    }

    public function test_a_fee_item_a_bulk_charge_still_points_at_is_hidden_rather_than_deleted(): void
    {
        $this->apply([$this->ana])->assertSessionHasNoErrors();
        // Every student's share gone, as cancelling the enrollment does; the bulk charge stays.
        $this->within($this->school, fn () => StudentCharge::query()->where('bulk_charge_id', $this->lastBulkCharge()->id)->delete());

        $this->actingAs($this->admin($this->school))->post($this->school->url("fees/items/{$this->fieldTrip->id}/remove"))
            ->assertRedirect()
            ->assertSessionHas('status', 'Field trip has been removed from your fee items. What already uses it is unchanged.');

        $this->assertNotNull($this->within($this->school, fn () => $this->fieldTrip->fresh()->hidden_at));
    }

    public function test_a_closed_school_year_takes_no_bulk_charges(): void
    {
        $this->apply([$this->ana])->assertSessionHasNoErrors();
        $bulk = $this->lastBulkCharge();
        $this->closeYear();

        $this->apply([$this->ben])->assertSessionHasErrors('school_year_id');
        $this->assertSame(1, $this->bulkCount());

        $this->assertNull($this->actingAs($this->cashier)->get($this->school->url("payments/bulk-charges/{$bulk->id}"))->inertiaProps('addUrl'));
        $this->addTo($bulk, [$this->ben])->assertSessionHasErrors('charge');
        $this->assertSame(['Ana'], $this->chargedNames($bulk));
    }

    public function test_grade_levels_and_sections_must_be_the_schools_own_in_the_chosen_year(): void
    {
        $other = $this->school(['subdomain' => 'other']);
        [$otherLevel, $otherSection] = $this->within($other, function () use ($other) {
            $level = GradeLevel::factory()->create([
                'level_category_id' => LevelCategory::factory()->create(['school_id' => $other->id])->id,
                'name' => 'Grade 7',
            ]);
            $section = Section::factory()->create([
                'school_id' => $other->id,
                'school_year_id' => SchoolYear::factory()->create(['school_id' => $other->id])->id,
                'grade_level_id' => $level->id,
            ]);

            return [$level, $section];
        });
        $nextYearsSection = $this->within($this->school, fn () => Section::factory()->create([
            'school_id' => $this->school->id,
            'school_year_id' => $this->upcomingYear($this->school)->id,
            'grade_level_id' => $this->rizal->grade_level_id,
            'name' => 'Luna',
        ]));

        $this->apply([$this->ana], BulkCharge::FOR_GRADE_LEVELS, [$otherLevel->id])->assertSessionHasErrors('target_ids');
        $this->apply([$this->ana], BulkCharge::FOR_SECTIONS, [$otherSection->id])->assertSessionHasErrors('target_ids');
        $this->apply([$this->ana], BulkCharge::FOR_SECTIONS, [$this->rizal->id, $nextYearsSection->id])->assertSessionHasErrors('target_ids');
        $this->apply([$this->ana], BulkCharge::FOR_SECTIONS, [])->assertSessionHasErrors('target_ids');

        $this->assertSame(0, $this->bulkCount());
    }

    public function test_staff_without_add_charges_cannot_open_or_use_bulk_charges(): void
    {
        $this->apply([$this->ana])->assertSessionHasNoErrors();
        $bulk = $this->lastBulkCharge();

        // Pages send them to the dashboard with a note (bootstrap/app.php); actions are refused outright.
        $this->actingAs($this->registrar)->get($this->school->url('payments/bulk-charges'))->assertRedirect($this->school->url());
        $this->actingAs($this->registrar)->get($this->school->url('payments/bulk-charges/create'))->assertRedirect($this->school->url());
        $this->actingAs($this->registrar)->get($this->school->url("payments/bulk-charges/{$bulk->id}"))->assertRedirect($this->school->url());
        $this->apply([$this->ben], by: $this->registrar)->assertForbidden();
        $this->actingAs($this->registrar)
            ->post($this->school->url("payments/bulk-charges/{$bulk->id}/students"), ['student_year_ids' => [$this->ben->id]])
            ->assertForbidden();

        $this->assertSame(1, $this->bulkCount());
        $this->assertSame(['Ana'], $this->chargedNames($bulk));
    }
}
