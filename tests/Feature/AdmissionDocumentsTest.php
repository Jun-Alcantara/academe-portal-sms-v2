<?php

namespace Tests\Feature;

use App\Admission\AdmissionForm;
use App\Models\AdmissionFormField;
use App\Models\AdmissionFormGroup;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\PaymentPlan;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * Documents on the admission form: a parent attaching them, the server
 * refusing what it should, and staff opening them through links that
 * expire and work only for them.
 *
 * Every refusal is sent straight at the server, so what is proven is the
 * server's rule and not the browser's.
 */
class AdmissionDocumentsTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpSchools;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake(ApplicationDocument::DISK);
    }

    /** @return array{0: School, 1: SchoolYear, 2: PaymentPlan} */
    private function openSchool(): array
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);

        return [$school, $year, $cash];
    }

    private function upload(School $school, string $field, UploadedFile $file): TestResponse
    {
        return $this->postJson($school->url('online-admission/documents'), ['field' => $field, 'file' => $file]);
    }

    private function pdf(string $name = 'birth-certificate.pdf', int $kilobytes = 300): UploadedFile
    {
        return UploadedFile::fake()->create($name, $kilobytes, 'application/pdf');
    }

    /**
     * Refused, and given nothing of the file. Staff of this school are taken
     * to their dashboard rather than shown a bare error page.
     */
    private function assertRefused(TestResponse $response, School $school): void
    {
        $response->assertRedirect($school->url());
        $this->assertNotInstanceOf(StreamedResponse::class, $response->baseResponse);
    }

    private function requireDocument(School $school, string $key): void
    {
        $this->within($school, fn () => AdmissionFormField::query()->where('key', $key)->update(['is_required' => true]));
    }

    public function test_the_form_has_a_documents_group_of_file_questions(): void
    {
        [$school] = $this->openSchool();

        $groups = collect($this->get($school->url('online-admission'))->inertiaProps('groups'));
        $documents = $groups->firstWhere('key', 'documents');

        $this->assertSame('Documents', $documents['label']);
        $this->assertSame(['psa_birth_certificate', 'report_card'], array_column($documents['fields'], 'key'));
        $this->assertSame(['file', 'file'], array_column($documents['fields'], 'type'));
        $this->assertFalse($documents['fields'][0]['required']);
    }

    public function test_a_school_whose_form_was_made_before_documents_existed_gets_the_group(): void
    {
        [$school] = $this->openSchool();

        // As a school provisioned before this ticket would be.
        $this->within($school, function () {
            AdmissionFormField::query()->whereIn('key', ['psa_birth_certificate', 'report_card'])->delete();
            AdmissionFormGroup::query()->where('key', 'documents')->delete();
        });

        $groups = $this->within($school, fn () => app(AdmissionForm::class)->picture($school));

        $this->assertSame('documents', last($groups)['key']);
        $this->assertCount(2, last($groups)['fields']);
    }

    public function test_a_jpg_png_or_pdf_is_held_privately_under_a_random_name(): void
    {
        [$school] = $this->openSchool();

        foreach ([$this->pdf(), UploadedFile::fake()->image('card.jpg'), UploadedFile::fake()->image('card.png')] as $file) {
            $this->upload($school, 'report_card', $file)
                ->assertCreated()
                ->assertJsonStructure(['token', 'name', 'size']);
        }

        $documents = $this->within($school, fn () => ApplicationDocument::all());
        $this->assertCount(3, $documents);

        foreach ($documents as $document) {
            $this->assertNull($document->application_id);
            $this->assertStringStartsWith("{$school->subdomain}/admission-documents/", $document->path);
            $this->assertStringNotContainsString('card', $document->path);
            Storage::disk(ApplicationDocument::DISK)->assertExists($document->path);
        }

        $this->assertSame([], Storage::disk('public')->allFiles("{$school->subdomain}/admission-documents"));
    }

    public function test_another_type_or_a_file_over_10mb_is_refused_with_the_reason(): void
    {
        [$school] = $this->openSchool();

        $this->upload($school, 'report_card', UploadedFile::fake()->create('setup.exe', 100, 'application/x-msdownload'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file' => 'Only JPG, PNG and PDF files can be attached.']);

        $this->upload($school, 'report_card', UploadedFile::fake()->create('notes.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'))
            ->assertJsonValidationErrors('file');

        $this->upload($school, 'report_card', $this->pdf(kilobytes: 10 * 1024 + 1))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['file' => 'The file is larger than 10MB. Attach a smaller one.']);

        $this->assertSame(0, $this->within($school, fn () => ApplicationDocument::count()));
        $this->assertSame([], Storage::disk(ApplicationDocument::DISK)->allFiles());
    }

    public function test_only_a_file_question_of_this_form_takes_a_file(): void
    {
        [$school] = $this->openSchool();

        $this->upload($school, 'fn', $this->pdf())->assertJsonValidationErrors('field');
        $this->upload($school, 'not_a_question', $this->pdf())->assertJsonValidationErrors('field');

        // A question the school turned off is not asked, so takes nothing.
        $this->within($school, fn () => AdmissionFormField::query()->where('key', 'report_card')->update(['is_enabled' => false]));
        $this->upload($school, 'report_card', $this->pdf())->assertJsonValidationErrors('field');
    }

    public function test_a_required_document_must_be_attached(): void
    {
        [$school, $year, $cash] = $this->openSchool();
        $this->requireDocument($school, 'psa_birth_certificate');

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash))
            ->assertSessionHasErrors(['answers.psa_birth_certificate' => 'Attach the PSA Birth Certificate.']);

        $this->assertSame(0, $this->within($school, fn () => Application::count()));
    }

    public function test_a_refused_send_keeps_the_files_and_the_next_send_attaches_them(): void
    {
        [$school, $year, $cash] = $this->openSchool();
        $this->requireDocument($school, 'psa_birth_certificate');

        $token = $this->upload($school, 'psa_birth_certificate', $this->pdf('PSA Juan.pdf'))->json('token');
        $answers = ['psa_birth_certificate' => ['token' => $token, 'name' => 'PSA Juan.pdf', 'size' => 1]];

        // Refused for something else: the file is still held.
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, $answers + ['fn' => '']))
            ->assertSessionHasErrors('answers.fn')
            ->assertSessionDoesntHaveErrors('answers.psa_birth_certificate');

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, $answers))
            ->assertSessionHasNoErrors();

        $application = $this->within($school, fn () => Application::sole());
        $document = $this->within($school, fn () => ApplicationDocument::sole());

        $this->assertSame($application->id, $document->application_id);
        $this->assertSame('psa_birth_certificate', $document->field_key);
        $this->assertSame(['document_id' => $document->id, 'name' => 'PSA Juan.pdf'], $application->answers['psa_birth_certificate']);
        $this->assertStringNotContainsString($token, json_encode($application->answers));
    }

    public function test_a_file_cannot_be_sent_twice_or_for_another_question_or_school(): void
    {
        [$school, $year, $cash] = $this->openSchool();
        $token = $this->upload($school, 'psa_birth_certificate', $this->pdf())->json('token');

        // Held for one question, so not for another.
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['report_card' => ['token' => $token]]))
            ->assertSessionHasErrors(['answers.report_card' => 'This file has expired. Attach it again.']);

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['psa_birth_certificate' => ['token' => $token]]))
            ->assertSessionHasNoErrors();

        // Already sent with that application.
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['psa_birth_certificate' => ['token' => $token]]))
            ->assertSessionHasErrors('answers.psa_birth_certificate');

        $this->assertSame(1, $this->within($school, fn () => Application::count()));
    }

    /** @return array{0: School, 1: Application, 2: ApplicationDocument} */
    private function sentWithDocument(): array
    {
        [$school, $year, $cash] = $this->openSchool();
        $token = $this->upload($school, 'psa_birth_certificate', UploadedFile::fake()->createWithContent('psa.pdf', '%PDF-1.4 the birth certificate'))->json('token');
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['psa_birth_certificate' => ['token' => $token]]))
            ->assertSessionHasNoErrors();

        return [$school, ...$this->within($school, fn () => [Application::sole(), ApplicationDocument::sole()])];
    }

    public function test_staff_who_review_applicants_open_a_file_through_a_fresh_link(): void
    {
        [$school, $application, $document] = $this->sentWithDocument();
        $registrar = $this->staffWith($school, 'Registrar');

        // On the application's own page, under the question it answers.
        $groups = $this->actingAs($registrar)->get($school->url("applicants/{$application->id}"))->inertiaProps('groups');
        $answer = collect(collect($groups)->firstWhere('label', 'Documents')['answers'])->firstWhere('key', 'psa_birth_certificate');
        $this->assertSame('PSA Birth Certificate', $answer['label']);
        $this->assertSame([
            'name' => 'psa.pdf',
            'url' => $school->url("applicants/{$application->id}/documents/{$document->id}"),
        ], $answer['document']);

        $link = $this->actingAs($registrar)->get($answer['document']['url'])->assertRedirect()->headers->get('Location');
        $this->assertStringContainsString('signature=', $link);
        $this->assertStringStartsWith($school->url(), $link);

        $file = $this->actingAs($registrar)->get($link)->assertOk();
        $this->assertSame('%PDF-1.4 the birth certificate', $file->streamedContent());
        $this->assertSame('nosniff', $file->headers->get('X-Content-Type-Options'));
    }

    public function test_a_link_stops_working_after_five_minutes_and_needs_its_signature(): void
    {
        [$school, $application, $document] = $this->sentWithDocument();
        $registrar = $this->staffWith($school, 'Registrar');

        $link = $this->actingAs($registrar)
            ->get($school->url("applicants/{$application->id}/documents/{$document->id}"))
            ->headers->get('Location');

        $this->assertRefused($this->actingAs($registrar)->get($school->url("applicants/{$application->id}/documents/{$document->id}/file")), $school);

        $this->travel(4)->minutes();
        $this->actingAs($registrar)->get($link)->assertOk();

        $this->travel(2)->minutes();
        $this->assertRefused($this->actingAs($registrar)->get($link), $school);
    }

    public function test_a_link_never_works_without_the_permission_or_from_another_school(): void
    {
        [$school, $application, $document] = $this->sentWithDocument();
        $registrar = $this->staffWith($school, 'Registrar');
        $link = $this->actingAs($registrar)
            ->get($school->url("applicants/{$application->id}/documents/{$document->id}"))
            ->headers->get('Location');

        // Signed in at the same school, but not allowed to review applicants.
        $cashier = $this->staffWith($school, 'Cashier');
        $this->assertRefused($this->actingAs($cashier)->get($link), $school);
        $this->assertRefused($this->actingAs($cashier)->get($school->url("applicants/{$application->id}/documents/{$document->id}")), $school);

        // Not signed in at all.
        $this->app['auth']->forgetGuards();
        $this->get($link)->assertRedirect();

        // A registrar of another school, with the link copied onto their own address.
        $other = $this->school(['subdomain' => 'other', 'prefix' => 'OT']);
        $theirs = $this->staffWith($other, 'Registrar');
        $copied = str_replace("//{$school->subdomain}.", '//other.', $link);
        // Their school is not open yet, and the link's signature names this school's address: refused either way.
        $this->assertContains($this->actingAs($theirs)->get($copied)->status(), [403, 404]);
        $this->actingAs($theirs)->get($link)->assertForbidden();
    }

    public function test_a_file_is_never_at_a_public_address(): void
    {
        [$school, , $document] = $this->sentWithDocument();

        $this->assertFalse(Storage::disk('public')->exists($document->path));
        $this->assertContains($this->get($school->url("storage/{$document->path}"))->status(), [403, 404]);
        $this->assertContains($this->get(url("storage/{$document->path}"))->status(), [403, 404]);
    }

    public function test_files_never_sent_are_deleted_after_a_day_and_sent_ones_are_kept(): void
    {
        [$school, , $sent] = $this->sentWithDocument();
        $old = $this->upload($school, 'report_card', $this->pdf())->json('token');
        $this->travel(25)->hours();
        $fresh = $this->upload($school, 'report_card', $this->pdf())->json('token');

        $this->artisan('admission:prune-held-documents')->assertSuccessful();

        $left = $this->within($school, fn () => ApplicationDocument::query()->pluck('token')->all());
        $this->assertEqualsCanonicalizing([$sent->token, $fresh], $left);
        $this->assertNotContains($old, $left);
        $this->assertCount(2, Storage::disk(ApplicationDocument::DISK)->allFiles());
    }

    public function test_a_school_admin_adds_a_file_question_to_any_group(): void
    {
        [$school] = $this->openSchool();
        $admin = $this->admin($school);

        $page = $this->actingAs($admin)->get($school->url('admission/form'))->assertOk()->inertiaProps();
        $this->assertContains('file', $page['addableTypes']);

        $groups = $page['groups'];
        $groups[2]['fields'][] = [
            'key' => 'custom_aaaaaaaaaaa1', 'label' => 'Medical certificate', 'type' => 'file', 'options' => [],
            'helpText' => '', 'width' => 'half', 'required' => true, 'enabled' => true, 'system' => false,
            'custom' => true, 'showIf' => null,
        ];

        $this->actingAs($admin)->post($school->url('admission/form'), ['version' => $page['version'], 'groups' => $groups])
            ->assertSessionHasNoErrors();

        $field = collect($this->get($school->url('online-admission'))->inertiaProps('groups'))
            ->flatMap(fn ($group) => $group['fields'])
            ->firstWhere('key', 'custom_aaaaaaaaaaa1');
        $this->assertSame('file', $field['type']);
        $this->assertTrue($field['required']);

        $this->upload($school, 'custom_aaaaaaaaaaa1', $this->pdf())->assertCreated();
    }
}
