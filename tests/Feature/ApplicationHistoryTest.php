<?php

namespace Tests\Feature;

use App\Models\AdmissionFormField;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\PaymentPlan;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The applicant page as staff read it: the history of the back and forth,
 * what changed each time the family sent changes, whose move it is now and
 * what staff can do, with what was applied for leading the answers.
 */
class ApplicationHistoryTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpSchools;

    private School $school;

    private SchoolYear $year;

    private PaymentPlan $cash;

    private PaymentPlan $quarterly;

    private User $registrar;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake(ApplicationDocument::DISK);

        [$school] = $this->admissionSchool();
        $this->year = $this->runningYear($school);
        $this->cash = $this->completeYear($school, $this->year);
        $this->quarterly = $this->completeYear($school, $this->year, 'Quarterly');
        $this->openAdmission($school, $this->year);
        $this->school = $school->fresh();
        $this->registrar = $this->staffWith($this->school, 'Registrar');
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function submitted(array $answers = []): Application
    {
        auth()->logout();

        $this->post($this->school->url('online-admission'), $this->application($this->school, $this->year, $this->cash, $answers))
            ->assertSessionHasNoErrors();

        return $this->within($this->school, fn () => Application::query()->latest('id')->firstOrFail());
    }

    private function staffDoes(Application $application, string $action, array $input = []): void
    {
        $this->actingAs($this->registrar)
            ->post($this->school->url("applicants/{$application->id}/{$action}"), $input)
            ->assertSessionHasNoErrors();
    }

    /**
     * The family finds the application and sends it again with these answers changed.
     *
     * @param  array<string, mixed>  $answers
     */
    private function familySendsChanges(Application $application, array $answers, string $gradeLevel = 'Grade 7', ?PaymentPlan $plan = null): void
    {
        auth()->logout();

        $this->post($this->school->url('online-admission/status'), [
            'reference' => $application->reference,
            'guardian_email' => $application->guardian_email,
        ]);

        $this->post(
            $this->school->url('online-admission/status/update'),
            $this->application($this->school, $this->year, $plan ?? $this->cash, $answers, $gradeLevel),
        )->assertSessionHasNoErrors();
    }

    /** @return array<string, mixed> */
    private function page(Application $application): array
    {
        return $this->actingAs($this->registrar)->get($this->school->url("applicants/{$application->id}"))->inertiaProps();
    }

    public function test_the_history_lists_every_step_newest_first_with_who_did_it_and_the_notes(): void
    {
        $application = $this->submitted();

        $this->staffDoes($application, 'send-back', ['note' => 'Juan goes by Juanito on his records, and he is in Grade 8.']);
        $this->familySendsChanges($application, ['fn' => 'Juanito', 'nickname' => 'Nito'], 'Grade 8', $this->quarterly);
        $this->staffDoes($application, 'waitlist', ['note' => 'Grade 8 is full for now.']);
        $this->staffDoes($application, 'decline', ['reason' => 'No place opened this year.']);

        $history = $this->page($application)['history'];

        $this->assertSame(['declined', 'waitlisted', 'changed', 'sent_back', 'sent'], array_column($history, 'kind'));
        $this->assertSame(
            [$this->registrar->name, $this->registrar->name, 'the family', $this->registrar->name, 'the family'],
            array_column($history, 'actor'),
        );
        $this->assertSame(
            ['No place opened this year.', 'Grade 8 is full for now.', null, 'Juan goes by Juanito on his records, and he is in Grade 8.', null],
            array_column($history, 'note'),
        );
        $this->assertSame('Reason sent to the family', $history[0]['noteLabel']);

        // Only what reads differently, in words, as it was at the time.
        $this->assertEqualsCanonicalizing([
            ['label' => 'Program/Level', 'before' => 'Grade 7', 'after' => 'Grade 8'],
            ['label' => 'First Name', 'before' => 'Juan', 'after' => 'Juanito'],
            ['label' => 'Nickname', 'before' => null, 'after' => 'Nito'],
            ['label' => 'Payment plan', 'before' => 'Cash', 'after' => 'Quarterly'],
        ], $history[2]['changes']);
    }

    public function test_a_replaced_file_is_a_change_even_with_the_same_name(): void
    {
        $this->within($this->school, fn () => AdmissionFormField::query()->where('key', 'psa_birth_certificate')->update(['is_required' => true]));
        $upload = fn () => $this->postJson($this->school->url('online-admission/documents'), [
            'field' => 'psa_birth_certificate',
            'file' => UploadedFile::fake()->create('psa.pdf', 200, 'application/pdf'),
        ])->json('token');

        $application = $this->submitted(['psa_birth_certificate' => ['token' => $upload()]]);
        $this->staffDoes($application, 'send-back', ['note' => 'The birth certificate is blurry. Attach a clearer copy.']);
        $this->familySendsChanges($application, ['psa_birth_certificate' => ['token' => $upload()]]);

        $this->assertSame(
            [['label' => 'PSA Birth Certificate', 'before' => 'psa.pdf', 'after' => 'psa.pdf']],
            $this->page($application)['history'][0]['changes'],
        );
    }

    public function test_sending_again_with_nothing_changed_records_no_changes(): void
    {
        $application = $this->submitted();
        $this->staffDoes($application, 'send-back', ['note' => 'Check the birthdate.']);
        $this->familySendsChanges($application, []);

        $this->assertSame([], $this->page($application)['history'][0]['changes']);
    }

    public function test_the_page_says_whose_move_it_is_and_offers_only_what_makes_sense(): void
    {
        $application = $this->submitted();

        $page = $this->page($application);
        $this->assertSame(['waitingOn' => 'staff', 'text' => 'Waiting for your decision.'], $page['nextStep']);
        $this->assertSame(['approve', 'send_back', 'waitlist', 'decline'], $page['actions']);

        $this->staffDoes($application, 'send-back', ['note' => 'Check the birthdate.']);
        $page = $this->page($application);
        $this->assertSame('family', $page['nextStep']['waitingOn']);
        $this->assertSame(['approve', 'waitlist', 'decline'], $page['actions']);

        $this->staffDoes($application, 'waitlist');
        $page = $this->page($application);
        $this->assertSame('staff', $page['nextStep']['waitingOn']);
        $this->assertStringStartsWith('On the waiting list since', $page['nextStep']['text']);
        $this->assertSame(['approve', 'send_back', 'decline'], $page['actions']);

        $this->staffDoes($application, 'approve');
        $page = $this->page($application);
        $this->assertNull($page['nextStep']);
        $this->assertSame([], $page['actions']);
        $this->assertSame('approved', $page['history'][0]['kind']);
    }

    public function test_what_was_applied_for_includes_the_payment_plan_and_leads_the_answers(): void
    {
        $application = $this->submitted();

        $groups = $this->page($application)['groups'];

        $this->assertSame('system', $groups[0]['key']);
        $this->assertSame('Cash', collect($groups[0]['answers'])->firstWhere('label', 'Payment plan')['value']);
        $this->assertNull(collect($groups)->skip(1)->flatMap(fn (array $group) => $group['answers'])->firstWhere('label', 'Payment plan'));
    }

    public function test_the_family_never_sees_the_history(): void
    {
        $application = $this->submitted();
        $this->staffDoes($application, 'send-back', ['note' => 'Check the birthdate.']);

        auth()->logout();
        $this->post($this->school->url('online-admission/status'), [
            'reference' => $application->reference,
            'guardian_email' => $application->guardian_email,
        ]);

        $status = $this->get($this->school->url('online-admission/status'))->inertiaProps();
        $form = $this->get($this->school->url('online-admission/status/update'))->inertiaProps();

        $this->assertArrayNotHasKey('history', $status);
        $this->assertArrayNotHasKey('history', $status['application']);
        $this->assertArrayNotHasKey('history', $form);
    }
}
