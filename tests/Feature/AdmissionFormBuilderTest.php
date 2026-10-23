<?php

namespace Tests\Feature;

use App\Enums\SchoolStatus;
use App\Http\Requests\School\Admission\SaveAdmissionFormRequest;
use App\Models\AdmissionFormDraft;
use App\Models\AdmissionFormField;
use App\Models\AdmissionFormGroup;
use App\Models\Application;
use App\Models\PaymentPlan;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The admission form builder: one form per school, saved live or kept
 * aside as a draft with a preview link.
 *
 * Changes are posted the way the builder posts them, the whole form at
 * once, drawn from what the builder was shown.
 */
class AdmissionFormBuilderTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpSchools;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    /**
     * What the builder was shown.
     *
     * @return array{version: string, groups: list<array<string, mixed>>}
     */
    private function builder(School $school, User $user): array
    {
        $page = $this->actingAs($user)->get($school->url('admission/form'))->assertOk()->inertiaProps();

        return ['version' => $page['version'], 'groups' => $page['groups']];
    }

    /**
     * The builder's form with one question changed, found by key.
     *
     * @param  array{version: string, groups: list<array<string, mixed>>}  $form
     * @param  array<string, mixed>  $changes
     * @return array{version: string, groups: list<array<string, mixed>>}
     */
    private function change(array $form, string $key, array $changes): array
    {
        foreach ($form['groups'] as $g => $group) {
            foreach ($group['fields'] as $f => $field) {
                if ($field['key'] === $key) {
                    $form['groups'][$g]['fields'][$f] = $changes + $field;
                }
            }
        }

        return $form;
    }

    /**
     * @param  array{version: string, groups: list<array<string, mixed>>}  $form
     * @param  array<string, mixed>  $field
     * @return array{version: string, groups: list<array<string, mixed>>}
     */
    private function add(array $form, string $groupKey, array $field): array
    {
        foreach ($form['groups'] as $g => $group) {
            if ($group['key'] === $groupKey) {
                $form['groups'][$g]['fields'][] = $field + [
                    'options' => [], 'helpText' => '', 'width' => 'half', 'required' => false,
                    'enabled' => true, 'system' => false, 'custom' => true, 'showIf' => null,
                ];
            }
        }

        return $form;
    }

    private function save(School $school, User $user, array $form, string $how = ''): TestResponse
    {
        return $this->actingAs($user)->post($school->url('admission/form'.$how), $form);
    }

    /** @return array<string, array<string, mixed>> the public form's fields, by key */
    private function publicFields(School $school, string $path = 'online-admission'): array
    {
        return collect($this->get($school->url($path))->inertiaProps('groups'))
            ->flatMap(fn ($group) => $group['fields'])
            ->keyBy('key')
            ->all();
    }

    /** @return array{0: School, 1: User, 2: SchoolYear, 3: PaymentPlan} */
    private function openForAdmission(): array
    {
        [$school, $admin] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);

        return [$school, $admin, $year, $cash];
    }

    public function test_the_builder_shows_every_group_and_question_in_order(): void
    {
        [$school, $admin] = $this->admissionSchool();

        $form = $this->builder($school, $admin);

        $this->assertSame(['system', 'guardian', 'student', 'address', 'mother', 'father', 'documents'], array_column($form['groups'], 'key'));
        $this->assertSame('academic_year_id', $form['groups'][0]['fields'][0]['key']);
        $this->assertTrue($form['groups'][0]['fields'][0]['system']);
        $this->assertCount(17, $form['groups'][2]['fields']);
    }

    public function test_questions_can_be_turned_off_required_relabelled_resized_and_reordered(): void
    {
        [$school, $admin, $year, $cash] = $this->openForAdmission();

        $form = $this->builder($school, $admin);
        $form = $this->change($form, 'nickname', ['enabled' => false]);
        $form = $this->change($form, 'religion', ['required' => true, 'label' => 'Faith', 'helpText' => 'As on the baptismal certificate.', 'width' => 'full']);
        // Mother's questions in the opposite order.
        $form['groups'][4]['fields'] = array_reverse($form['groups'][4]['fields']);

        $this->save($school, $admin, $form)->assertSessionHasNoErrors();

        $fields = $this->publicFields($school);
        $this->assertArrayNotHasKey('nickname', $fields);
        $this->assertSame('Faith', $fields['religion']['label']);
        $this->assertTrue($fields['religion']['required']);
        $this->assertSame('As on the baptismal certificate.', $fields['religion']['helpText']);
        $this->assertSame('full', $fields['religion']['width']);

        $mother = collect($this->get($school->url('online-admission'))->inertiaProps('groups'))->firstWhere('key', 'mother');
        $this->assertSame('mother_employer_company_name', $mother['fields'][0]['key']);

        // The server follows: religion is now required, nickname is ignored.
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash))
            ->assertSessionHasErrors('answers.religion');
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['religion' => 'Catholic', 'nickname' => 'Jun']))
            ->assertSessionHasNoErrors();
        $this->assertArrayNotHasKey('nickname', $this->within($school, fn () => Application::sole()->answers));
    }

    public function test_a_system_question_stays_on_and_required_whatever_is_sent(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $form = $this->builder($school, $admin);

        $this->save($school, $admin, $this->change($form, 'fn', ['enabled' => false]))->assertSessionHasErrors();
        $this->save($school, $admin, $this->change($form, 'guardian_email', ['required' => false]))->assertSessionHasErrors();
        $this->save($school, $admin, $this->change($form, 'gender', ['options' => ['Male', 'Female', 'Other']]))->assertSessionHasNoErrors();

        // A system question's choices are the standard form's; the change is not kept.
        $this->assertSame(['Male', 'Female'], $this->publicFields($school)['gender']['options']);

        // Its wording can change.
        $form = $this->builder($school, $admin);
        $this->save($school, $admin, $this->change($form, 'fn', ['label' => "Student's first name"]))->assertSessionHasNoErrors();
        $this->assertSame("Student's first name", $this->publicFields($school)['fn']['label']);
    }

    public function test_a_school_adds_questions_of_every_kind_and_parents_answer_them(): void
    {
        [$school, $admin, $year, $cash] = $this->openForAdmission();

        $form = $this->builder($school, $admin);
        $form = $this->add($form, 'student', ['key' => 'custom_aaaaaaaaaaa1', 'label' => 'How did you hear about us?', 'type' => 'select', 'options' => ['Facebook', ' Friends ', '']]);
        $form = $this->add($form, 'student', ['key' => 'custom_aaaaaaaaaaa2', 'label' => 'Shirt size', 'type' => 'radio', 'options' => ['S', 'M', 'L'], 'required' => true]);
        $form = $this->add($form, 'student', ['key' => 'custom_aaaaaaaaaaa3', 'label' => 'Clubs', 'type' => 'checkbox', 'options' => ['Choir', 'Chess']]);
        $form = $this->add($form, 'student', ['key' => 'custom_aaaaaaaaaaa4', 'label' => 'Bus stop', 'type' => 'text']);
        $form = $this->add($form, 'address', ['key' => 'custom_aaaaaaaaaaa5', 'label' => 'Second address', 'type' => 'address', 'width' => 'full']);

        $this->save($school, $admin, $form)->assertSessionHasNoErrors();

        $fields = $this->publicFields($school);
        $this->assertSame(['Facebook', 'Friends'], $fields['custom_aaaaaaaaaaa1']['options']);
        $this->assertSame('radio', $fields['custom_aaaaaaaaaaa2']['type']);
        $this->assertSame('address', $fields['custom_aaaaaaaaaaa5']['type']);

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash))
            ->assertSessionHasErrors('answers.custom_aaaaaaaaaaa2');

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, [
            'custom_aaaaaaaaaaa1' => 'Friends',
            'custom_aaaaaaaaaaa2' => 'M',
            'custom_aaaaaaaaaaa3' => ['Chess'],
            'custom_aaaaaaaaaaa4' => 'Corner of Mabini',
        ]))->assertSessionHasNoErrors();

        $answers = $this->within($school, fn () => Application::sole()->answers);
        $this->assertSame('M', $answers['custom_aaaaaaaaaaa2']);
        $this->assertSame(['Chess'], $answers['custom_aaaaaaaaaaa3']);
    }

    public function test_a_question_that_cannot_be_kept_is_refused(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $form = $this->builder($school, $admin);

        // A drop-down with nothing to choose from.
        $this->save($school, $admin, $this->add($form, 'student', ['key' => 'custom_aaaaaaaaaaa1', 'label' => 'Size', 'type' => 'select']))
            ->assertSessionHasErrors('groups.2.fields.17.options');

        // A kind of question a school cannot add.
        $this->save($school, $admin, $this->add($form, 'student', ['key' => 'custom_aaaaaaaaaaa1', 'label' => 'Year', 'type' => 'school_year']))
            ->assertSessionHasErrors('groups.2.fields.17.type');

        // A key not of the shape a new question takes.
        $this->save($school, $admin, $this->add($form, 'student', ['key' => 'fn2', 'label' => 'Again', 'type' => 'text']))
            ->assertSessionHasErrors();

        // A question with no label.
        $this->save($school, $admin, $this->change($form, 'nickname', ['label' => '']))
            ->assertSessionHasErrors('groups.2.fields.3.label');

        // A standard question left out rather than turned off.
        $form['groups'][2]['fields'] = array_values(array_filter($form['groups'][2]['fields'], fn ($field) => $field['key'] !== 'nickname'));
        $this->save($school, $admin, $form)->assertSessionHasErrors('form');
    }

    public function test_a_question_shown_only_sometimes_is_required_only_while_shown(): void
    {
        [$school, $admin, $year, $cash] = $this->openForAdmission();

        $form = $this->builder($school, $admin);
        $form = $this->add($form, 'student', [
            'key' => 'custom_aaaaaaaaaaa1', 'label' => 'Previous school address', 'type' => 'text', 'required' => true,
            'showIf' => ['field' => 'student_type', 'equals' => 'transferee'],
        ]);
        $this->save($school, $admin, $form)->assertSessionHasNoErrors();

        $this->assertSame(['field' => 'student_type', 'equals' => 'transferee'], $this->publicFields($school)['custom_aaaaaaaaaaa1']['showIf']);

        // A new student never sees it, so it is not required.
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash))->assertSessionHasNoErrors();

        // A transferee does.
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['student_type' => 'transferee']))
            ->assertSessionHasErrors('answers.custom_aaaaaaaaaaa1');
    }

    public function test_a_rule_must_point_at_a_question_with_choices_and_one_of_them(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $form = $this->builder($school, $admin);

        $this->save($school, $admin, $this->change($form, 'nickname', ['showIf' => ['field' => 'fn', 'equals' => 'Juan']]))
            ->assertSessionHasErrors('groups.2.fields.3.showIf');
        $this->save($school, $admin, $this->change($form, 'nickname', ['showIf' => ['field' => 'gender', 'equals' => 'Other']]))
            ->assertSessionHasErrors('groups.2.fields.3.showIf');
        $this->save($school, $admin, $this->change($form, 'nickname', ['showIf' => ['field' => 'gender', 'equals' => 'Female']]))
            ->assertSessionHasNoErrors();
    }

    public function test_a_rule_that_depends_on_a_question_that_is_off_is_ignored(): void
    {
        [$school, $admin, $year, $cash] = $this->openForAdmission();

        $form = $this->builder($school, $admin);
        $form = $this->change($form, 'allergies', ['required' => true, 'showIf' => ['field' => 'feeding', 'equals' => 'Mix']]);
        $form = $this->change($form, 'feeding', ['enabled' => false]);
        $this->save($school, $admin, $form)->assertSessionHasNoErrors();

        // Feeding is never asked, so the rule can never be met: Allergies shows, and is required.
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash))
            ->assertSessionHasErrors('answers.allergies');
    }

    public function test_removing_a_question_keeps_past_answers_and_never_reuses_its_key(): void
    {
        [$school, $admin, $year, $cash] = $this->openForAdmission();

        $form = $this->add($this->builder($school, $admin), 'student', ['key' => 'custom_aaaaaaaaaaa1', 'label' => 'Bus stop', 'type' => 'text']);
        $this->save($school, $admin, $form)->assertSessionHasNoErrors();
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['custom_aaaaaaaaaaa1' => 'Mabini']));

        $form = $this->builder($school, $admin);
        $form['groups'][2]['fields'] = array_values(array_filter($form['groups'][2]['fields'], fn ($field) => $field['key'] !== 'custom_aaaaaaaaaaa1'));
        $this->save($school, $admin, $form)->assertSessionHasNoErrors();

        $this->assertArrayNotHasKey('custom_aaaaaaaaaaa1', $this->publicFields($school));
        $this->within($school, function () {
            $removed = AdmissionFormField::query()->where('key', 'custom_aaaaaaaaaaa1')->sole();
            $this->assertNotNull($removed->removed_at);
            $this->assertSame('Bus stop', $removed->label);
            $this->assertSame('Mabini', Application::sole()->answers['custom_aaaaaaaaaaa1']);
        });

        $form = $this->add($this->builder($school, $admin), 'student', ['key' => 'custom_aaaaaaaaaaa1', 'label' => 'Something new', 'type' => 'text']);
        $this->save($school, $admin, $form)->assertSessionHasErrors();
    }

    public function test_a_draft_leaves_the_live_form_alone_and_has_its_own_preview(): void
    {
        [$school, $admin] = $this->openForAdmission();

        $this->save($school, $admin, $this->change($this->builder($school, $admin), 'nickname', ['label' => 'Pet name']), '/draft')
            ->assertSessionHasNoErrors();

        $this->assertSame('Nickname', $this->publicFields($school)['nickname']['label']);

        $draft = $this->within($school, fn () => AdmissionFormDraft::sole());
        $builder = $this->actingAs($admin)->get($school->url('admission/form'))->inertiaProps();
        $this->assertSame($school->url("online-admission/preview/{$draft->preview_token}"), $builder['draft']['previewUrl']);
        $this->assertSame('Pet name', collect($builder['groups'][2]['fields'])->firstWhere('key', 'nickname')['label']);

        // The preview shows the draft, with sending switched off, to anyone holding the link.
        $this->app['auth']->forgetGuards();
        $this->get($school->url("online-admission/preview/{$draft->preview_token}"))
            ->assertInertia(fn ($page) => $page->where('preview', true)->where('submitUrl', null));
        $this->assertSame('Pet name', $this->publicFields($school, "online-admission/preview/{$draft->preview_token}")['nickname']['label']);

        // Saving the draft for real puts it live and ends the draft and its link.
        $this->save($school, $admin, $this->builder($school, $admin))->assertSessionHasNoErrors();
        $this->assertSame('Pet name', $this->publicFields($school)['nickname']['label']);
        $this->assertSame(0, $this->within($school, fn () => AdmissionFormDraft::count()));
        $this->get($school->url("online-admission/preview/{$draft->preview_token}"))->assertNotFound();
    }

    public function test_a_discarded_draft_is_gone_and_the_builder_shows_the_live_form_again(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $this->save($school, $admin, $this->change($this->builder($school, $admin), 'nickname', ['label' => 'Pet name']), '/draft');
        $token = $this->within($school, fn () => AdmissionFormDraft::sole()->preview_token);

        $this->actingAs($admin)->post($school->url('admission/form/draft/discard'))->assertSessionHasNoErrors();

        $builder = $this->actingAs($admin)->get($school->url('admission/form'))->inertiaProps();
        $this->assertNull($builder['draft']);
        $this->assertSame('Nickname', collect($builder['groups'][2]['fields'])->firstWhere('key', 'nickname')['label']);
        $this->get($school->url("online-admission/preview/{$token}"))->assertNotFound();
    }

    public function test_a_builder_left_open_while_the_form_changed_elsewhere_is_refused(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $stale = $this->builder($school, $admin);

        $this->save($school, $admin, $this->change($this->builder($school, $admin), 'nickname', ['label' => 'Pet name']))->assertSessionHasNoErrors();

        $this->save($school, $admin, $this->change($stale, 'religion', ['label' => 'Faith']))
            ->assertSessionHasErrors(['form' => SaveAdmissionFormRequest::OUT_OF_DATE]);
        $this->save($school, $admin, $stale, '/draft')
            ->assertSessionHasErrors(['form' => SaveAdmissionFormRequest::OUT_OF_DATE]);

        $this->assertSame('Pet name', $this->publicFields($school)['nickname']['label']);
    }

    public function test_staff_without_the_permission_cannot_open_or_change_the_builder(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $form = $this->builder($school, $admin);
        $registrar = $this->staffWith($school, 'Registrar');

        $this->actingAs($registrar)->get($school->url('admission/form'))->assertRedirect($school->url());
        $this->save($school, $registrar, $this->change($form, 'nickname', ['label' => 'Pet name']))->assertForbidden();
        $this->save($school, $registrar, $form, '/draft')->assertForbidden();
        $this->actingAs($registrar)->post($school->url('admission/form/draft/discard'))->assertForbidden();

        $this->assertSame('Nickname', $this->publicFields($school)['nickname']['label']);
    }

    public function test_one_schools_form_and_draft_never_reach_another(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $other = $this->school(['subdomain' => 'other']);
        $this->within($other, fn () => $other->update(['status' => SchoolStatus::Active]));

        $this->save($school, $admin, $this->change($this->builder($school, $admin), 'nickname', ['label' => 'Pet name']))->assertSessionHasNoErrors();
        $this->save($school, $admin, $this->change($this->builder($school, $admin), 'religion', ['label' => 'Faith']), '/draft');
        $token = $this->within($school, fn () => AdmissionFormDraft::sole()->preview_token);

        $this->assertSame('Nickname', $this->publicFields($other)['nickname']['label']);
        $this->get($other->url("online-admission/preview/{$token}"))->assertNotFound();
    }

    /**
     * @param  array{version: string, groups: list<array<string, mixed>>}  $form
     * @param  list<array<string, mixed>>  $fields
     * @return array{version: string, groups: list<array<string, mixed>>}
     */
    private function addGroup(array $form, string $key, string $label, array $fields = []): array
    {
        $form['groups'][] = ['key' => $key, 'label' => $label, 'custom' => true, 'fields' => []];

        foreach ($fields as $field) {
            $form = $this->add($form, $key, $field);
        }

        return $form;
    }

    /** @return list<string> the public form's group labels, in order */
    private function publicGroups(School $school): array
    {
        return collect($this->get($school->url('online-admission'))->inertiaProps('groups'))->pluck('label')->all();
    }

    public function test_a_school_adds_a_group_of_its_own_and_parents_answer_it(): void
    {
        [$school, $admin, $year, $cash] = $this->openForAdmission();

        $form = $this->addGroup($this->builder($school, $admin), 'group_aaaaaaaaaaa1', ' Health ', [
            ['key' => 'custom_aaaaaaaaaaa1', 'label' => 'Blood type', 'type' => 'select', 'options' => ['A', 'B', 'AB', 'O'], 'required' => true],
        ]);
        $this->save($school, $admin, $form)->assertSessionHasNoErrors();

        $this->assertSame('Health', last($this->publicGroups($school)));
        $this->assertSame('Health', $this->builder($school, $admin)['groups'][7]['label']);
        $this->assertTrue($this->builder($school, $admin)['groups'][7]['custom']);

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash))
            ->assertSessionHasErrors('answers.custom_aaaaaaaaaaa1');
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['custom_aaaaaaaaaaa1' => 'O']))
            ->assertSessionHasNoErrors();
    }

    public function test_groups_can_be_renamed_and_reordered(): void
    {
        [$school, $admin] = $this->openForAdmission();

        $form = $this->builder($school, $admin);
        $form['groups'][1]['label'] = 'Parent or guardian';
        // Father before Mother.
        [$form['groups'][4], $form['groups'][5]] = [$form['groups'][5], $form['groups'][4]];
        $this->save($school, $admin, $form)->assertSessionHasNoErrors();

        $this->assertSame(
            ['Applying for', 'Parent or guardian', 'Student Information', 'Address', 'Father Information', 'Mother Information', 'Documents'],
            $this->publicGroups($school),
        );
    }

    public function test_a_group_with_no_questions_is_not_shown_to_parents(): void
    {
        [$school, $admin] = $this->openForAdmission();

        $this->save($school, $admin, $this->addGroup($this->builder($school, $admin), 'group_aaaaaaaaaaa1', 'Later'))->assertSessionHasNoErrors();

        $this->assertNotContains('Later', $this->publicGroups($school));
        $this->assertSame('Later', $this->builder($school, $admin)['groups'][7]['label']);
    }

    public function test_removing_a_group_the_school_added_removes_its_questions_and_never_reuses_its_key(): void
    {
        [$school, $admin] = $this->openForAdmission();

        $form = $this->addGroup($this->builder($school, $admin), 'group_aaaaaaaaaaa1', 'Health', [
            ['key' => 'custom_aaaaaaaaaaa1', 'label' => 'Blood type', 'type' => 'text'],
        ]);
        $this->save($school, $admin, $form)->assertSessionHasNoErrors();

        $form = $this->builder($school, $admin);
        array_pop($form['groups']);
        $this->save($school, $admin, $form)->assertSessionHasNoErrors();

        $this->assertNotContains('Health', $this->publicGroups($school));
        $this->assertArrayNotHasKey('custom_aaaaaaaaaaa1', $this->publicFields($school));
        $this->within($school, function () {
            $this->assertNotNull(AdmissionFormGroup::query()->where('key', 'group_aaaaaaaaaaa1')->sole()->removed_at);
            $this->assertNotNull(AdmissionFormField::query()->where('key', 'custom_aaaaaaaaaaa1')->sole()->removed_at);
        });

        $this->save($school, $admin, $this->addGroup($this->builder($school, $admin), 'group_aaaaaaaaaaa1', 'Again'))
            ->assertSessionHasErrors('form');
    }

    public function test_a_standard_group_cannot_be_removed_and_every_group_needs_a_name(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $form = $this->builder($school, $admin);

        $withoutDocuments = $form;
        array_pop($withoutDocuments['groups']);
        $this->save($school, $admin, $withoutDocuments)->assertSessionHasErrors('form');

        $unnamed = $form;
        $unnamed['groups'][1]['label'] = '';
        $this->save($school, $admin, $unnamed)->assertSessionHasErrors('groups.1.label');

        $this->save($school, $admin, $this->addGroup($form, 'not-a-group-key', 'Health'))->assertSessionHasErrors('form');

        $this->assertSame(7, count($this->builder($school, $admin)['groups']));
    }
}
