<?php

namespace Tests\Feature;

use App\Http\Requests\Admission\CheckApplicationStatusRequest;
use App\Mail\ApplicationReceived;
use App\Models\Application;
use App\Models\PaymentPlan;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpEnrollment;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The public page where a parent checks an application with its reference
 * number and guardian email: what it shows at each stage, that it always
 * shows the stage as it is now, and that it gives nothing away to someone
 * guessing.
 */
class ApplicationStatusTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpEnrollment, SetsUpSchools;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    /**
     * A school taking applications, with a registrar. Every school starts
     * at the same address, so a test with two names the first one too.
     *
     * @return array{0: School, 1: SchoolYear, 2: PaymentPlan, 3: User, 4: User}
     */
    private function openSchool(string $subdomain = 'mpnhs', string $prefix = 'SJ'): array
    {
        [$school, $admin] = $this->admissionSchool();
        $school->update(['subdomain' => $subdomain, 'prefix' => $prefix]);
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);

        return [$school->fresh(), $year, $cash, $this->staffWith($school, 'Registrar'), $admin];
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function submitted(School $school, SchoolYear $year, PaymentPlan $plan, array $answers = []): Application
    {
        auth()->logout();

        $this->post($school->url('online-admission'), $this->application($school, $year, $plan, $answers))
            ->assertSessionHasNoErrors();

        return $this->within($school, fn () => Application::query()->latest('id')->firstOrFail());
    }

    private function lookUp(School $school, string $reference, string $email = 'maria.santos@example.com'): TestResponse
    {
        auth()->logout();

        return $this->post($school->url('online-admission/status'), [
            'reference' => $reference,
            'guardian_email' => $email,
        ]);
    }

    /**
     * What the page shows for the application found, or null.
     *
     * @return array<string, mixed>|null
     */
    private function shown(School $school): ?array
    {
        auth()->logout();

        return $this->get($school->url('online-admission/status'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admission/Status'))
            ->inertiaProps('application');
    }

    public function test_a_parent_sees_the_student_school_year_grade_level_and_status_and_nothing_else(): void
    {
        [$school, $year, $cash] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash, ['nickname' => 'Jun', 'allergies' => 'Peanuts']);

        $this->assertNull($this->shown($school), 'Nothing is shown before a lookup.');

        // Typed loosely: lower case, spaces, the email in capitals.
        $this->lookUp($school, '  '.strtolower($application->reference).' ', 'Maria.Santos@EXAMPLE.com')
            ->assertSessionHasNoErrors()
            ->assertRedirect($school->url('online-admission/status'));

        $shown = $this->shown($school);

        $this->assertSame([
            'reference' => $application->reference,
            'studentName' => 'Juan Santos',
            'schoolYear' => $year->name,
            'gradeLevel' => 'Grade 7',
            'status' => 'Submitted',
            'tone' => 'warning',
            'message' => "{$school->name} received the application and is reviewing it. Check back here for the result.",
            'noteTitle' => null,
            'note' => null,
            'updateUrl' => null,
        ], $shown);
    }

    public function test_a_decision_shows_the_next_time_the_page_opens_with_the_reason_or_next_steps(): void
    {
        [$school, $year, $cash, $registrar] = $this->openSchool();
        $approved = $this->submitted($school, $year, $cash);
        $declined = $this->submitted($school, $year, $cash, ['fn' => 'Ana', 'guardian_email' => 'ana.parent@example.com']);

        $this->lookUp($school, $approved->reference);
        $this->assertSame('Submitted', $this->shown($school)['status']);

        $this->actingAs($registrar)->post($school->url("applicants/{$approved->id}/approve"))->assertSessionHasNoErrors();

        // Nothing to do but open the page again.
        $shown = $this->shown($school);
        $this->assertSame('Approved', $shown['status']);
        $this->assertSame('Next steps', $shown['noteTitle']);
        $this->assertSame(School::DEFAULT_ADMISSION_NEXT_STEPS, $shown['note']);

        $this->actingAs($registrar)
            ->post($school->url("applicants/{$declined->id}/decline"), ['reason' => 'Grade 7 is full this year.'])
            ->assertSessionHasNoErrors();

        $this->lookUp($school, $declined->reference, 'ana.parent@example.com');
        $shown = $this->shown($school);
        $this->assertSame('Declined', $shown['status']);
        $this->assertSame('Reason from the school', $shown['noteTitle']);
        $this->assertSame('Grade 7 is full this year.', $shown['note']);
    }

    public function test_the_schools_own_next_steps_show_straight_away_and_emptying_them_brings_back_the_standard_text(): void
    {
        [$school, $year, $cash, $registrar, $admin] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash);
        $this->actingAs($registrar)->post($school->url("applicants/{$application->id}/approve"));

        $this->actingAs($admin)->get($school->url('admission'))
            ->assertInertia(fn ($page) => $page->where('settings.nextSteps', School::DEFAULT_ADMISSION_NEXT_STEPS));

        $this->actingAs($admin)
            ->post($school->url('admission'), [
                'parents_pick_plan' => true,
                'next_steps' => "  Visit the registrar on weekdays.\nBring the PSA birth certificate.  ",
            ])
            ->assertSessionHasNoErrors();

        $this->lookUp($school, $application->reference);
        $this->assertSame("Visit the registrar on weekdays.\nBring the PSA birth certificate.", $this->shown($school)['note']);

        $this->actingAs($admin)->post($school->url('admission'), ['parents_pick_plan' => true, 'next_steps' => '']);

        $this->assertNull($school->fresh()->admission_next_steps);
        $this->assertSame(School::DEFAULT_ADMISSION_NEXT_STEPS, $this->shown($school)['note']);
    }

    public function test_once_staff_enroll_the_student_the_same_lookup_shows_enrolled(): void
    {
        [$student, $record] = $this->approvedStudent();
        $application = $student->application;

        $this->lookUp($this->school, $application->reference);
        $this->assertSame('Approved', $this->shown($this->school)['status']);

        $this->enroll($this->registrar, $student, $record)->assertSessionHasNoErrors();

        $shown = $this->shown($this->school);
        $this->assertSame('Enrolled', $shown['status']);
        $this->assertSame("Juan Santos is enrolled in {$this->year->name}.", $shown['message']);
        $this->assertNull($shown['note']);
    }

    public function test_a_wrong_reference_or_a_wrong_email_gets_the_same_message(): void
    {
        [$school, $year, $cash] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash);

        $this->lookUp($school, $application->reference, 'someone.else@example.com')
            ->assertSessionHasErrors([CheckApplicationStatusRequest::FORM_ERROR => CheckApplicationStatusRequest::NOT_FOUND]);

        $this->lookUp($school, 'SJ-A2026-09999')
            ->assertSessionHasErrors([CheckApplicationStatusRequest::FORM_ERROR => CheckApplicationStatusRequest::NOT_FOUND]);

        $this->assertNull($this->shown($school));
    }

    public function test_another_schools_application_is_never_found_or_shown_here(): void
    {
        [$school, $year, $cash] = $this->openSchool('first');
        $ours = $this->submitted($school, $year, $cash);

        // The same prefix, so the other school's first application has the very same reference.
        [$other, $otherYear, $otherCash] = $this->openSchool('other', 'SJ');
        $theirs = $this->submitted($other, $otherYear, $otherCash, ['fn' => 'Pedro', 'guardian_email' => 'pedro.parent@example.com']);
        $this->assertSame($ours->reference, $theirs->reference);

        $this->lookUp($school, $theirs->reference, 'pedro.parent@example.com')
            ->assertSessionHasErrors([CheckApplicationStatusRequest::FORM_ERROR => CheckApplicationStatusRequest::NOT_FOUND]);

        // Found on the other school's page, it is remembered for that school only.
        $this->lookUp($other, $theirs->reference, 'pedro.parent@example.com')->assertSessionHasNoErrors();
        $this->assertSame('Pedro Santos', $this->shown($other)['studentName']);
        $this->assertNull($this->shown($school));
    }

    public function test_checking_another_application_starts_from_an_empty_form(): void
    {
        [$school, $year, $cash] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash);
        $this->lookUp($school, $application->reference);

        $this->post($school->url('online-admission/status/forget'))
            ->assertRedirect($school->url('online-admission/status'));

        $this->assertNull($this->shown($school));
    }

    public function test_many_tries_from_one_place_are_refused(): void
    {
        [$school, $year, $cash] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash);

        for ($try = 1; $try <= 20; $try++) {
            $this->lookUp($school, "SJ-A2026-0{$try}")
                ->assertSessionHasErrors([CheckApplicationStatusRequest::FORM_ERROR => CheckApplicationStatusRequest::NOT_FOUND]);
        }

        // Even the right pair, once the limit is reached.
        $this->lookUp($school, $application->reference)
            ->assertSessionHasErrors([CheckApplicationStatusRequest::FORM_ERROR => CheckApplicationStatusRequest::TOO_MANY]);
        $this->assertNull($this->shown($school));
    }

    public function test_the_confirmation_screen_and_email_link_to_the_status_page(): void
    {
        [$school, $year, $cash] = $this->openSchool();
        $application = $this->submitted($school, $year, $cash);
        $statusUrl = $school->url('online-admission/status');

        $this->get($school->url('online-admission/received'))
            ->assertInertia(fn ($page) => $page->where('statusUrl', $statusUrl));

        Mail::assertSent(ApplicationReceived::class, function (ApplicationReceived $mail) use ($application, $statusUrl) {
            $mail->assertSeeInHtml($statusUrl);

            return $mail->application->is($application);
        });
    }
}
