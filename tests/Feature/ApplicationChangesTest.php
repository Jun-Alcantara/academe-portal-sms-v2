<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\SchoolYearStatus;
use App\Http\Requests\Admission\SubmitApplicationRequest;
use App\Http\Requests\Admission\UpdateApplicationRequest;
use App\Mail\ApplicationSentBack;
use App\Mail\ApplicationWaitlisted;
use App\Models\AdmissionFormField;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\FeeScheduleItem;
use App\Models\PaymentPlan;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The two steps before a decision: staff sending an application back to
 * the family for changes, which the family makes from the status page, and
 * the waiting list. Neither is a decision, so staff can still approve,
 * decline or send back from either.
 *
 * Refusals are sent straight at the server, so what is proven is the
 * server's rule and not the page's.
 */
class ApplicationChangesTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpSchools;

    private School $school;

    private SchoolYear $year;

    private PaymentPlan $cash;

    private User $registrar;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake(ApplicationDocument::DISK);

        [$school] = $this->admissionSchool();
        $this->year = $this->runningYear($school);
        $this->cash = $this->completeYear($school, $this->year);
        $this->openAdmission($school, $this->year);
        $this->school = $school->fresh();
        $this->registrar = $this->staffWith($this->school, 'Registrar');
    }

    /**
     * Sent through the public form, as a parent sends it.
     *
     * @param  array<string, mixed>  $answers
     */
    private function submitted(array $answers = []): Application
    {
        auth()->logout();

        $this->post($this->school->url('online-admission'), $this->application($this->school, $this->year, $this->cash, $answers))
            ->assertSessionHasNoErrors();

        return $this->within($this->school, fn () => Application::query()->latest('id')->firstOrFail());
    }

    private function sendBack(Application $application, string $note = 'Please attach the Grade 6 report card.'): TestResponse
    {
        return $this->actingAs($this->registrar)->post($this->school->url("applicants/{$application->id}/send-back"), ['note' => $note]);
    }

    private function waitlist(Application $application, ?string $note = null): TestResponse
    {
        return $this->actingAs($this->registrar)->post($this->school->url("applicants/{$application->id}/waitlist"), ['note' => $note]);
    }

    /** The parent finds the application on the status page, as they would from the email. */
    private function findAsParent(Application $application): void
    {
        auth()->logout();

        $this->post($this->school->url('online-admission/status'), [
            'reference' => $application->reference,
            'guardian_email' => $application->guardian_email,
        ])->assertSessionHasNoErrors();
    }

    /**
     * @param  array<string, mixed>  $answers  answers to change
     */
    private function sendChanges(array $answers = [], string $gradeLevel = 'Grade 7'): TestResponse
    {
        auth()->logout();

        return $this->post(
            $this->school->url('online-admission/status/update'),
            $this->application($this->school, $this->year, $this->cash, $answers, $gradeLevel),
        );
    }

    /** @return array<string, mixed>|null */
    private function statusShown(): ?array
    {
        auth()->logout();

        return $this->get($this->school->url('online-admission/status'))->inertiaProps('application');
    }

    private function fresh(Application $application): Application
    {
        return $this->within($this->school, fn () => $application->fresh());
    }

    public function test_staff_send_an_application_back_with_a_note_and_the_family_is_emailed_where_to_fix_it(): void
    {
        $application = $this->submitted();

        $this->sendBack($application, '')->assertSessionHasErrors('note');
        $this->assertSame(ApplicationStatus::Submitted, $this->fresh($application)->status);

        $this->sendBack($application)
            ->assertSessionHasNoErrors()
            ->assertRedirect($this->school->url("applicants/{$application->id}"));

        $application = $this->fresh($application);
        $this->assertSame(ApplicationStatus::NeedsChanges, $application->status);
        $this->assertSame('Please attach the Grade 6 report card.', $application->staff_note);
        $this->assertSame($this->registrar->id, $application->staff_note_by);

        Mail::assertSent(ApplicationSentBack::class, function (ApplicationSentBack $mail) {
            $mail->assertSeeInHtml('Please attach the Grade 6 report card.');
            $mail->assertSeeInHtml($this->school->url('online-admission/status'));

            return $mail->hasTo('maria.santos@example.com');
        });

        $page = $this->actingAs($this->registrar)->get($this->school->url("applicants/{$application->id}"))->inertiaProps();
        $this->assertSame('Needs changes', $page['application']['status']);
        $this->assertSame('sent_back', $page['history'][0]['kind']);
        $this->assertSame('Please attach the Grade 6 report card.', $page['history'][0]['note']);
        $this->assertSame('family', $page['nextStep']['waitingOn']);
        $this->assertTrue($page['can']['decide']);

        $this->assertSame(
            [$application->reference],
            array_column($this->get($this->school->url('applicants?status=needs_changes'))->inertiaProps('applications'), 'reference'),
        );
    }

    public function test_the_status_page_shows_the_note_and_an_update_button_only_while_changes_are_needed(): void
    {
        $application = $this->submitted();
        $this->findAsParent($application);
        $this->assertNull($this->statusShown()['updateUrl']);

        $this->sendBack($application);

        $shown = $this->statusShown();
        $this->assertSame('Needs changes', $shown['status']);
        $this->assertSame('What to change', $shown['noteTitle']);
        $this->assertSame('Please attach the Grade 6 report card.', $shown['note']);
        $this->assertSame($this->school->url('online-admission/status/update'), $shown['updateUrl']);
    }

    public function test_the_update_form_opens_filled_in_with_the_earlier_answers_and_only_its_own_year(): void
    {
        $upcoming = $this->upcomingYear($this->school);
        $this->completeYear($this->school, $upcoming, 'Upcoming cash');
        $this->openAdmission($this->school, $upcoming);

        $application = $this->submitted(['nickname' => 'Jun']);
        $this->sendBack($application);
        $this->findAsParent($application);

        $page = $this->get($this->school->url('online-admission/status/update'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('Admission/Form'))
            ->inertiaProps();

        $this->assertSame([$this->year->id], array_column($page['years'], 'id'), 'Only its own year, though another is open.');
        $this->assertSame((string) $this->year->id, $page['initial']['answers']['academic_year_id']);
        $this->assertSame('Juan', $page['initial']['answers']['fn']);
        $this->assertSame('Jun', $page['initial']['answers']['nickname']);
        $this->assertSame((string) $this->level($this->school, 'Grade 7')->id, $page['initial']['answers']['program_id']);
        $this->assertSame($this->cash->id, $page['initial']['paymentPlanId']);
        $this->assertSame($application->reference, $page['update']['reference']);
        $this->assertSame('Please attach the Grade 6 report card.', $page['update']['note']);
    }

    public function test_sending_changes_keeps_the_reference_and_puts_it_back_for_review(): void
    {
        $application = $this->submitted();
        $this->sendBack($application);
        $this->findAsParent($application);

        $this->sendChanges(['fn' => 'Juanito', 'nickname' => 'Nito'], 'Grade 8')
            ->assertSessionHasNoErrors()
            ->assertRedirect($this->school->url('online-admission/status'));

        $this->assertSame(1, $this->within($this->school, fn () => Application::count()), 'No second application.');

        $application = $this->fresh($application);
        $this->assertSame(ApplicationStatus::Submitted, $application->status);
        $this->assertSame('Juanito Santos', $application->studentName());
        $this->assertSame('Nito', $application->answers['nickname']);
        $this->assertSame($this->level($this->school, 'Grade 8')->id, $application->grade_level_id);
        $this->assertNotNull($application->resubmitted_at);

        // Told once, straight after sending.
        $this->get($this->school->url('online-admission/status'))
            ->assertInertia(fn ($page) => $page->where('justUpdated', true)->where('application.status', 'Submitted'));
        $this->get($this->school->url('online-admission/status'))->assertInertia(fn ($page) => $page->where('justUpdated', false));

        $page = $this->actingAs($this->registrar)->get($this->school->url("applicants/{$application->id}"))->inertiaProps();
        $this->assertSame('Waiting for approval', $page['application']['status']);
        $this->assertNotNull($page['application']['resubmittedOn']);
        $this->assertSame('staff', $page['nextStep']['waitingOn']);
        $this->assertStringStartsWith('The family sent changes on', $page['nextStep']['text']);

        // Sent, it can no longer be changed until the school asks again.
        $this->sendChanges(['fn' => 'Again'])->assertSessionHasErrors([UpdateApplicationRequest::FORM_ERROR => UpdateApplicationRequest::NOT_OPEN]);
        $this->get($this->school->url('online-admission/status/update'))->assertRedirect($this->school->url('online-admission/status'));
    }

    public function test_changes_are_not_held_to_the_hourly_limit_on_new_applications(): void
    {
        $application = $this->submitted();
        $this->sendBack($application);
        $this->findAsParent($application);

        for ($sent = 1; $sent < SubmitApplicationRequest::SENT_PER_HOUR; $sent++) {
            $this->submitted(['fn' => "Child {$sent}"]);
        }

        $this->post($this->school->url('online-admission'), $this->application($this->school, $this->year, $this->cash, ['fn' => 'One too many']))
            ->assertSessionHasErrors([SubmitApplicationRequest::FORM_ERROR => SubmitApplicationRequest::TOO_MANY]);

        $this->sendChanges()->assertSessionHasNoErrors();
    }

    public function test_changes_go_through_with_admission_off_but_not_once_the_year_is_closed(): void
    {
        $application = $this->submitted();
        $this->sendBack($application);
        $this->findAsParent($application);

        $this->within($this->school, fn () => $this->year->update(['admission_open' => false]));
        $this->sendChanges()->assertSessionHasNoErrors();

        $this->sendBack($application);
        $this->within($this->school, fn () => $this->year->update(['status' => SchoolYearStatus::Closed]));

        $this->sendChanges()->assertSessionHasErrors([UpdateApplicationRequest::FORM_ERROR => UpdateApplicationRequest::YEAR_CLOSED]);
        $this->get($this->school->url('online-admission/status/update'))->assertRedirect($this->school->url('online-admission/status'));
        $this->assertNull($this->statusShown()['updateUrl']);
        $this->assertSame(ApplicationStatus::NeedsChanges, $this->fresh($application)->status);
    }

    public function test_a_grade_level_no_longer_offered_must_be_changed_before_sending(): void
    {
        $application = $this->submitted();
        $this->sendBack($application);
        $this->findAsParent($application);

        // Grade 7 loses its prices, so the form no longer offers it.
        $this->within($this->school, fn () => FeeScheduleItem::query()
            ->whereHas('schedule', fn ($query) => $query->where('grade_level_id', $this->level($this->school, 'Grade 7')->id))
            ->get()
            ->each(fn (FeeScheduleItem $row) => $row->prices()->delete()));

        $this->sendChanges()->assertSessionHasErrors('answers.program_id');
        $this->assertSame(ApplicationStatus::NeedsChanges, $this->fresh($application)->status);

        $this->sendChanges([], 'Grade 8')->assertSessionHasNoErrors();
        $this->assertSame($this->level($this->school, 'Grade 8')->id, $this->fresh($application)->grade_level_id);
    }

    public function test_a_file_already_sent_is_kept_and_another_applications_file_is_refused(): void
    {
        $this->within($this->school, fn () => AdmissionFormField::query()->where('key', 'psa_birth_certificate')->update(['is_required' => true]));
        $upload = fn () => $this->postJson($this->school->url('online-admission/documents'), [
            'field' => 'psa_birth_certificate',
            'file' => UploadedFile::fake()->create('psa.pdf', 200, 'application/pdf'),
        ])->json('token');

        $other = $this->submitted(['fn' => 'Ana', 'guardian_email' => 'ana.parent@example.com', 'psa_birth_certificate' => ['token' => $upload()]]);
        $application = $this->submitted(['psa_birth_certificate' => ['token' => $upload()]]);
        $this->sendBack($application);
        $this->findAsParent($application);

        $kept = $this->get($this->school->url('online-admission/status/update'))->inertiaProps('initial.answers.psa_birth_certificate');
        $ours = $this->within($this->school, fn () => $application->documents()->sole());
        $this->assertSame(['document_id' => $ours->id, 'name' => 'psa.pdf', 'size' => $ours->size], $kept);

        $theirs = $this->within($this->school, fn () => $other->documents()->sole());
        $this->sendChanges(['psa_birth_certificate' => ['document_id' => $theirs->id]])
            ->assertSessionHasErrors('answers.psa_birth_certificate');

        $this->sendChanges(['psa_birth_certificate' => $kept])->assertSessionHasNoErrors();
        $this->assertSame($ours->id, $this->fresh($application)->answers['psa_birth_certificate']['document_id']);
    }

    public function test_staff_put_an_application_on_the_waiting_list_with_or_without_a_note(): void
    {
        $quiet = $this->submitted(['fn' => 'Ana', 'guardian_email' => 'ana.parent@example.com']);
        $noted = $this->submitted();

        $this->waitlist($quiet)->assertSessionHasNoErrors();
        $this->waitlist($noted, 'Grade 7 is full. You are third in line.')->assertSessionHasNoErrors();

        $this->assertSame(ApplicationStatus::WaitingList, $this->fresh($quiet)->status);
        $this->assertNull($this->fresh($quiet)->staff_note);
        Mail::assertSent(ApplicationWaitlisted::class, 2);
        Mail::assertSent(ApplicationWaitlisted::class, fn (ApplicationWaitlisted $mail) => $mail->hasTo('ana.parent@example.com'));

        $this->findAsParent($noted);
        $shown = $this->statusShown();
        $this->assertSame('Waiting list', $shown['status']);
        $this->assertSame('Grade 7 is full. You are third in line.', $shown['note']);
        $this->assertNull($shown['updateUrl']);
    }

    public function test_staff_can_approve_decline_or_send_back_from_either_step(): void
    {
        $approved = $this->submitted();
        $declined = $this->submitted(['fn' => 'Ana', 'guardian_email' => 'ana.parent@example.com']);
        $returned = $this->submitted(['fn' => 'Pia', 'guardian_email' => 'pia.parent@example.com']);

        $this->sendBack($approved);
        $this->actingAs($this->registrar)->post($this->school->url("applicants/{$approved->id}/approve"))->assertSessionHasNoErrors();

        $this->waitlist($declined);
        $this->actingAs($this->registrar)->post($this->school->url("applicants/{$declined->id}/decline"), ['reason' => 'No place opened.'])->assertSessionHasNoErrors();

        $this->waitlist($returned);
        $this->sendBack($returned)->assertSessionHasNoErrors();

        $this->assertSame(ApplicationStatus::Approved, $this->fresh($approved)->status);
        $this->assertSame(ApplicationStatus::Declined, $this->fresh($declined)->status);
        $this->assertSame(ApplicationStatus::NeedsChanges, $this->fresh($returned)->status);

        // Decided, it can no longer be sent back or waitlisted.
        $this->sendBack($approved)->assertSessionHasErrors('decision');
        $this->waitlist($declined)->assertSessionHasErrors('decision');
    }

    public function test_the_waiting_list_reads_oldest_first(): void
    {
        $this->travelTo(now()->subDays(3));
        $first = $this->submitted(['fn' => 'Ana', 'guardian_email' => 'ana.parent@example.com']);
        $this->travelTo(now()->addDay());
        $second = $this->submitted(['fn' => 'Pia', 'guardian_email' => 'pia.parent@example.com']);
        $this->travelBack();
        $third = $this->submitted();

        foreach ([$third, $first, $second] as $application) {
            $this->waitlist($application);
        }

        $this->assertSame(
            [$first->reference, $second->reference, $third->reference],
            array_column($this->actingAs($this->registrar)->get($this->school->url('applicants?status=waiting_list'))->inertiaProps('applications'), 'reference'),
        );
    }

    public function test_nothing_is_declined_automatically_however_long_it_waits(): void
    {
        $returned = $this->submitted();
        $waiting = $this->submitted(['fn' => 'Ana', 'guardian_email' => 'ana.parent@example.com']);
        $this->sendBack($returned);
        $this->waitlist($waiting);

        $this->travel(400)->days();
        $this->artisan('schedule:run');

        $this->assertSame(ApplicationStatus::NeedsChanges, $this->fresh($returned)->status);
        $this->assertSame(ApplicationStatus::WaitingList, $this->fresh($waiting)->status);
    }
}
