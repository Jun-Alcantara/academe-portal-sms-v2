<?php

namespace Tests\Feature;

use App\Models\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The Applicants list: every application sent to the school, for staff
 * allowed to review applicants, and nobody else.
 */
class ApplicantsListTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpSchools;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_a_registrar_sees_every_application_newest_first(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['fn' => 'Juan']));
        $this->travel(1)->minutes();
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['fn' => 'Ana', 'student_type' => 'transferee']));

        $registrar = $this->staffWith($school, 'Registrar');
        $page = $this->actingAs($registrar)->get($school->url('applicants'))->assertOk()->inertiaProps();

        $this->assertSame(['Ana Santos', 'Juan Santos'], collect($page['applications'])->pluck('studentName')->all());
        $this->assertSame([
            'reference' => "{$school->prefix}-A2026-00002",
            'studentName' => 'Ana Santos',
            'category' => 'Transferee',
            'gradeLevel' => 'Grade 7',
            'schoolYear' => '2026-2027',
            'plan' => 'Cash',
            'submittedOn' => now()->format('M j, Y'),
            'status' => 'Submitted',
        ], collect($page['applications'][0])->only([
            'reference', 'studentName', 'category', 'gradeLevel', 'schoolYear', 'plan', 'submittedOn', 'status',
        ])->all());

        // The guardian and the documents are on the application's own page, not in the list.
        $this->assertArrayNotHasKey('guardianName', $page['applications'][0]);
        $this->assertArrayNotHasKey('documents', $page['applications'][0]);

        $menu = collect($this->actingAs($registrar)->get($school->url())->inertiaProps('school.menu'))->pluck('key');
        $this->assertContains('applicants', $menu);
    }

    public function test_the_list_narrows_to_a_year_and_searches_by_student_guardian_or_reference(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $running = $this->runningYear($school);
        $upcoming = $this->upcomingYear($school);
        $cash = $this->completeYear($school, $running);
        $later = $this->completeYear($school, $upcoming, 'Cash 2027');
        $this->openAdmission($school, $running);
        $this->openAdmission($school, $upcoming);

        $this->post($school->url('online-admission'), $this->application($school, $running, $cash, ['fn' => 'Juan', 'ln' => 'dela Cruz']));
        $this->post($school->url('online-admission'), $this->application($school, $upcoming, $later, ['fn' => 'Ana', 'guardian_fn' => 'Rosa', 'guardian_ln' => 'Reyes']));

        $names = fn (string $query) => collect($this->actingAs($admin)->get($school->url("applicants{$query}"))->inertiaProps('applications'))
            ->pluck('studentName')->all();

        $this->assertSame(['Ana Santos'], $names("?year={$upcoming->id}"));
        $this->assertSame(['Juan dela Cruz'], $names("?year={$running->id}"));
        $this->assertSame(['Ana Santos', 'Juan dela Cruz'], $names('?year=all'));
        $this->assertSame(['Juan dela Cruz'], $names('?year=all&search=juan+cruz'));
        $this->assertSame(['Ana Santos'], $names('?year=all&search=rosa'));
        $this->assertSame(['Juan dela Cruz'], $names("?year=all&search={$school->prefix}-A2026"));
        $this->assertSame([], $names('?year=all&search=nobody'));
    }

    public function test_opened_fresh_it_shows_the_latest_year_taking_applications(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $running = $this->runningYear($school);
        $upcoming = $this->upcomingYear($school);
        $cash = $this->completeYear($school, $running);
        $later = $this->completeYear($school, $upcoming, 'Cash 2027');
        $this->openAdmission($school, $running);
        $this->openAdmission($school, $upcoming);

        $this->post($school->url('online-admission'), $this->application($school, $running, $cash, ['fn' => 'Juan']));
        $this->post($school->url('online-admission'), $this->application($school, $upcoming, $later, ['fn' => 'Ana']));

        $page = $this->actingAs($admin)->get($school->url('applicants'))->inertiaProps();
        $this->assertSame($upcoming->id, $page['filters']['year']);
        $this->assertSame(['Ana Santos'], collect($page['applications'])->pluck('studentName')->all());

        // With no year taking applications, every year is shown.
        $this->within($school, fn () => $upcoming->update(['admission_open' => false]));
        $this->within($school, fn () => $running->update(['admission_open' => false]));
        $page = $this->actingAs($admin)->get($school->url('applicants'))->inertiaProps();
        $this->assertNull($page['filters']['year']);
        $this->assertCount(2, $page['applications']);
    }

    public function test_the_list_narrows_to_one_grade(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);
        $grade8 = $this->level($school, 'Grade 8');

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['fn' => 'Juan']));
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['fn' => 'Ana'], 'Grade 8'));

        $page = $this->actingAs($admin)->get($school->url("applicants?grade={$grade8->id}"))->inertiaProps();

        $this->assertSame(['Ana Santos'], collect($page['applications'])->pluck('studentName')->all());
        $this->assertSame($grade8->id, $page['filters']['grade']);
        $this->assertContains('Grade 8', array_column($page['gradeLevels'], 'name'));
    }

    public function test_a_long_list_is_split_into_pages(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $this->within($school, fn () => Application::factory()->count(30)->create([
            'school_id' => $school->id,
            'school_year_id' => $year->id,
            'grade_level_id' => $this->level($school, 'Grade 7')->id,
            'level_category_id' => $this->level($school, 'Grade 7')->level_category_id,
        ]));

        $this->actingAs($admin)->get($school->url('applicants'))
            ->assertInertia(fn ($page) => $page->has('applications', 25)->where('pageCount', 2)->where('total', 30));
        $this->actingAs($admin)->get($school->url('applicants?page=2'))
            ->assertInertia(fn ($page) => $page->has('applications', 5)->where('page', 2));
    }

    public function test_staff_without_the_permission_cannot_open_it(): void
    {
        [$school] = $this->admissionSchool();
        $cashier = $this->staffWith($school, 'Cashier');

        $this->actingAs($cashier)->get($school->url('applicants'))->assertRedirect($school->url());

        $menu = collect($this->actingAs($cashier)->get($school->url())->inertiaProps('school.menu'))->pluck('key');
        $this->assertNotContains('applicants', $menu);
    }

    public function test_another_schools_applications_never_appear(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $other = $this->school(['subdomain' => 'other']);
        $this->within($other, fn () => Application::factory()->create(['school_id' => $other->id]));

        $this->actingAs($admin)->get($school->url('applicants'))
            ->assertInertia(fn ($page) => $page->where('applications', [])->where('total', 0));
    }
}
