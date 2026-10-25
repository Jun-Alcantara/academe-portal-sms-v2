<?php

namespace Tests\Feature;

use App\Enums\SchoolStatus;
use App\Enums\StudentStatus;
use App\Models\ApplicationDocument;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\StudentYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpEnrollment;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Yearly records, and the students list that reads them.
 *
 * Approving an application gives the student their first yearly record,
 * Pending enrollment, and the list filtered to that status is everyone
 * still waiting for a section.
 */
class StudentYearsTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpEnrollment, SetsUpSchools;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_approving_gives_the_student_a_pending_enrollment_record_for_that_year_and_grade_level(): void
    {
        [$student, $record] = $this->approvedStudent();

        $this->assertSame(StudentStatus::PendingEnrollment, $record->status);
        $this->assertSame($this->year->id, $record->school_year_id);
        $this->assertSame($this->level($this->school, 'Grade 7')->id, $record->grade_level_id);
        $this->assertSame($this->quarterly->id, $record->payment_plan_id);
        $this->assertNull($record->section_id);

        $first = $this->fresh($record)->statusChanges->sole();

        $this->assertNull($first->from_status);
        $this->assertSame(StudentStatus::PendingEnrollment, $first->to_status);
        $this->assertSame($this->registrar->id, $first->changed_by);
        $this->assertNotNull($first->changed_at);
    }

    public function test_approving_the_same_application_twice_never_makes_a_second_record(): void
    {
        [$student] = $this->approvedStudent();

        $this->actingAs($this->registrar)
            ->post($this->school->url("applicants/{$student->application_id}/approve"))
            ->assertSessionHasErrors('decision');

        $this->assertSame(1, $this->within($this->school, fn () => StudentYear::query()->count()));
    }

    public function test_students_approved_before_yearly_records_existed_are_given_one(): void
    {
        [$student, $record] = $this->approvedStudent();

        // As things stood before this change: a student, and no record.
        DB::table('student_status_changes')->delete();
        DB::table('student_years')->delete();

        $migration = require database_path('migrations/2026_10_25_034904_give_approved_students_a_yearly_record.php');
        $migration->up();
        $migration->up();

        $backfilled = $this->within($this->school, fn () => $student->years()->with('statusChanges')->sole());

        $this->assertSame(StudentStatus::PendingEnrollment, $backfilled->status);
        $this->assertSame($this->year->id, $backfilled->school_year_id);
        $this->assertSame($this->registrar->id, $backfilled->statusChanges->sole()->changed_by);
    }

    public function test_the_list_shows_each_students_number_name_grade_section_and_status(): void
    {
        [$student] = $this->approvedStudent('Juan');

        $row = $this->actingAs($this->registrar)
            ->get($this->school->url('students'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('School/Students/Index')->where('filters.year', $this->year->id))
            ->inertiaProps('students.0');

        $this->assertSame($student->student_number, $row['number']);
        $this->assertSame('Santos, Juan', $row['name']);
        $this->assertSame('Grade 7', $row['gradeLevel']);
        $this->assertNull($row['section']);
        $this->assertSame('Pending enrollment', $row['status']);
        $this->assertSame($this->school->url("students/{$student->id}"), $row['url']);

        $this->get($row['url'])->assertOk()->assertInertia(fn ($page) => $page
            ->component('School/Students/Show')
            ->where('student.number', $student->student_number)
            ->where('years.0.status', 'Pending enrollment'));
    }

    public function test_the_student_page_has_information_fees_and_documents_tabs(): void
    {
        Storage::fake(ApplicationDocument::DISK);
        $this->enrollmentSchool();

        auth()->logout();
        $token = $this->postJson($this->school->url('online-admission/documents'), [
            'field' => 'psa_birth_certificate',
            'file' => UploadedFile::fake()->createWithContent('psa.pdf', '%PDF-1.4 the birth certificate'),
        ])->json('token');

        [$student] = $this->approvedStudent(answers: ['psa_birth_certificate' => ['token' => $token]]);
        $document = $this->within($this->school, fn () => ApplicationDocument::query()->sole());

        $page = $this->actingAs($this->registrar)->get($this->school->url("students/{$student->id}"))->inertiaProps();

        $this->assertSame('information', $page['tab']);

        // The answers are on Information, without the files.
        $labels = array_column($page['details'], 'label');
        $this->assertContains('Student Information', $labels);
        $this->assertNotContains('Documents', $labels);

        // "Applying for" repeats the year and grade level the page already shows; the applicant's page keeps it.
        $this->assertNotContains('Applying for', $labels);
        $this->get($this->school->url("applicants/{$student->application_id}"))
            ->assertInertia(fn ($p) => $p->where('groups.0.label', 'Applying for'));

        // Every file question is on Documents. The one answered opens through the applicant's fresh-link address.
        $documents = collect($page['documents'])->keyBy('key');
        $this->assertSame([
            'key' => 'psa_birth_certificate',
            'label' => 'PSA Birth Certificate',
            'name' => 'psa.pdf',
            'url' => $this->school->url("applicants/{$student->application_id}/documents/{$document->id}"),
        ], $documents['psa_birth_certificate']);
        $this->assertTrue($documents->except('psa_birth_certificate')->every(fn ($row) => $row['name'] === null && $row['url'] === null));

        // The address picks the tab; anything else opens on Information.
        $this->get($this->school->url("students/{$student->id}?tab=fees"))->assertInertia(fn ($p) => $p->where('tab', 'fees'));
        $this->get($this->school->url("students/{$student->id}?tab=nope"))->assertInertia(fn ($p) => $p->where('tab', 'information'));
    }

    public function test_staff_who_cannot_review_applicants_see_the_documents_listed_but_cannot_open_them(): void
    {
        Storage::fake(ApplicationDocument::DISK);
        $this->enrollmentSchool();

        auth()->logout();
        $token = $this->postJson($this->school->url('online-admission/documents'), [
            'field' => 'psa_birth_certificate',
            'file' => UploadedFile::fake()->createWithContent('psa.pdf', '%PDF-1.4'),
        ])->json('token');

        [$student] = $this->approvedStudent(answers: ['psa_birth_certificate' => ['token' => $token]]);
        $document = $this->within($this->school, fn () => ApplicationDocument::query()->sole());
        $enroller = $this->enrollerWithDiscounts();

        $this->actingAs($enroller)
            ->get($this->school->url("students/{$student->id}?tab=documents"))
            ->assertInertia(fn ($page) => $page
                ->where('can.openDocuments', false)
                ->where('documents', fn ($documents) => collect($documents)->firstWhere('key', 'psa_birth_certificate')['name'] === 'psa.pdf'
                    && collect($documents)->every(fn ($row) => $row['url'] === null)));

        $this->actingAs($enroller)
            ->get($this->school->url("applicants/{$student->application_id}/documents/{$document->id}"))
            ->assertRedirect($this->school->url());
    }

    public function test_opened_fresh_the_list_shows_the_latest_year_taking_admission(): void
    {
        $this->approvedStudent();
        $upcoming = $this->upcomingYear($this->school);
        $opensOn = fn () => $this->actingAs($this->registrar)->get($this->school->url('students'))->inertiaProps('filters.year');

        // Next year exists but is not taking applications yet: still this year.
        $this->assertSame($this->year->id, $opensOn());

        $this->openAdmission($this->school, $upcoming);
        $this->assertSame($upcoming->id, $opensOn());

        // Taking applications for no year: the running year.
        $this->within($this->school, fn () => SchoolYear::query()->update(['admission_open' => false]));
        $this->assertSame($this->year->id, $opensOn());

        $this->get($this->school->url("students?year={$upcoming->id}"))
            ->assertInertia(fn ($page) => $page->where('filters.year', $upcoming->id)->has('students', 0));
    }

    public function test_filtering_by_pending_enrollment_shows_only_students_waiting_for_a_section(): void
    {
        [$juan, $juanRecord] = $this->approvedStudent('Juan');
        $this->approvedStudent('Ana', email: 'ana.parent@example.com');
        $this->enroll($this->registrar, $juan, $juanRecord)->assertSessionHasNoErrors();

        $this->actingAs($this->registrar)
            ->get($this->school->url("students?status=pending_enrollment&year={$this->year->id}"))
            ->assertInertia(fn ($page) => $page
                ->has('students', 1)
                ->where('students.0.name', 'Santos, Ana'));

        $this->get($this->school->url("students?status=enrolled&year={$this->year->id}"))
            ->assertInertia(fn ($page) => $page
                ->has('students', 1)
                ->where('students.0.name', 'Santos, Juan')
                ->where('students.0.section', 'Rizal'));
    }

    public function test_searching_by_name_or_student_number_finds_the_student(): void
    {
        [$juan] = $this->approvedStudent('Juan');
        $this->approvedStudent('Ana', email: 'ana.parent@example.com');

        $this->actingAs($this->registrar);

        foreach (['juan', 'Juan Santos', $juan->student_number] as $search) {
            $this->get($this->school->url('students?search='.urlencode($search)))
                ->assertInertia(fn ($page) => $page->has('students', 1)->where('students.0.name', 'Santos, Juan'));
        }
    }

    public function test_staff_without_enroll_students_cannot_open_the_list_or_a_student(): void
    {
        [$student] = $this->approvedStudent();
        $teacher = $this->staffWith($this->school, 'Teacher');

        $this->actingAs($teacher)->get($this->school->url('students'))->assertRedirect($this->school->url());
        $this->actingAs($teacher)->get($this->school->url("students/{$student->id}"))->assertRedirect($this->school->url());

        $this->actingAs($teacher)
            ->get($this->school->url())
            ->assertInertia(fn ($page) => $page->where(
                'school.menu',
                fn ($menu) => ! collect($menu)->pluck('key')->contains('students'),
            ));
    }

    public function test_one_school_never_sees_another_schools_students(): void
    {
        [$theirs] = $this->approvedStudent();
        $first = $this->school;

        $second = $this->school(['subdomain' => 'bnhs', 'status' => SchoolStatus::Active]);
        $secondAdmin = $this->admin($second);
        $this->within($second, fn () => SchoolYear::factory()->create(['school_id' => $second->id, 'status' => 'active']));

        $this->actingAs($secondAdmin)
            ->get($second->url('students'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('students', 0));

        $this->actingAs($secondAdmin)->get($second->url("students/{$theirs->id}"))->assertNotFound();

        $this->assertSame(1, $this->within($first, fn () => Student::query()->count()));
    }
}
