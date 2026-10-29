<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Enums\SchoolStatus;
use App\Http\Requests\Admission\SubmitApplicationRequest;
use App\Mail\ApplicationReceived;
use App\Models\Application;
use App\Models\FeeItem;
use App\Models\FeeItemOption;
use App\Models\FeeSchedule;
use App\Models\PaymentPlan;
use App\Models\PsgcArea;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The public admission form on a school's own address: what it offers, and
 * what it accepts.
 *
 * Every refusal is posted straight at the server, so what is proven is the
 * server's rule and not the browser's.
 */
class OnlineAdmissionTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpSchools;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_the_form_shows_the_school_and_its_default_fields_without_a_sign_in(): void
    {
        [$school] = $this->admissionSchool();
        $this->within($school, fn () => $school->update(['admission_privacy_text' => 'We keep your details safe.']));
        $this->app['auth']->forgetGuards();

        $page = $this->get($school->url('online-admission'))->assertOk()->inertiaProps();

        $this->assertSame($school->name, $page['schoolName']);
        $this->assertSame('We keep your details safe.', $page['privacyText']);

        $groups = collect($page['groups']);
        $this->assertSame(
            ['Applying for', 'Guardian Information', 'Student Information', 'Address', 'Mother Information', 'Father Information', 'Documents'],
            $groups->pluck('label')->all(),
        );

        $fields = $groups->flatMap(fn ($group) => $group['fields'])->keyBy('key');
        $this->assertCount(41, $fields);
        $this->assertArrayNotHasKey('academic_term_id', $fields);
        $this->assertArrayNotHasKey('peac_esc_grantee', $fields);
        $this->assertSame('address', $fields['address']['type']);
        $this->assertSame(['Male', 'Female'], $fields['gender']['options']);
        $this->assertTrue($fields['guardian_email']['required']);
        $this->assertFalse($fields['nickname']['required']);

        $this->assertSame(
            [['value' => 'new', 'label' => 'New student'], ['value' => 'transferee', 'label' => 'Transferee']],
            $page['studentCategories'],
        );
    }

    public function test_a_school_still_in_setup_has_no_form(): void
    {
        $school = $this->school();

        $this->get($school->url('online-admission'))->assertNotFound();
    }

    public function test_with_admission_off_everywhere_the_form_has_nothing_open(): void
    {
        [$school] = $this->admissionSchool();
        $this->completeYear($school, $this->runningYear($school));

        $this->get($school->url('online-admission'))
            ->assertInertia(fn ($page) => $page->where('years', []));
    }

    public function test_two_open_years_are_labelled_current_and_upcoming(): void
    {
        [$school] = $this->admissionSchool();
        $running = $this->runningYear($school);
        $upcoming = $this->upcomingYear($school);
        $this->completeYear($school, $running);
        $this->completeYear($school, $upcoming, 'Cash next year');
        $this->openAdmission($school, $running);
        $this->openAdmission($school, $upcoming);

        $this->get($school->url('online-admission'))
            ->assertInertia(fn ($page) => $page
                ->has('years', 2)
                ->where('years.0.name', '2026-2027')
                ->where('years.0.when', 'current')
                ->where('years.1.name', '2027-2028')
                ->where('years.1.when', 'upcoming'));
    }

    public function test_levels_and_grade_levels_come_in_teaching_order_without_archived_ones(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $this->completeYear($school, $year);
        $this->openAdmission($school, $year);
        $this->within($school, fn () => $this->level($school, 'Grade 8')->update(['archived_at' => now()]));

        $levels = collect($this->get($school->url('online-admission'))->inertiaProps('years.0.levels'));

        $this->assertSame(['Kindergarten', 'Elementary', 'Junior High School', 'Senior High School'], $levels->pluck('name')->all());
        $this->assertSame(
            ['Grade 7', 'Grade 9', 'Grade 10'],
            collect($levels->firstWhere('name', 'Junior High School')['gradeLevels'])->pluck('name')->all(),
        );
    }

    public function test_only_complete_plans_and_the_grade_levels_they_reach_are_offered(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $openAdmission = fn () => $this->openAdmission($school, $year);
        $openAdmission();

        // Priced for Grade 7 only, and hidden, and undated: three ways to not be offered.
        $quarterly = $this->plan($school, $year, 'Quarterly', ['Q1', 'Q2']);
        $this->price($school, $year, $this->level($school, 'Grade 7'), $quarterly);
        $hidden = $this->plan($school, $year, 'Old plan');
        $this->price($school, $year, $this->level($school, 'Grade 7'), $hidden);
        $this->within($school, fn () => $hidden->update(['hidden_at' => now()]));
        $monthly = $this->plan($school, $year, 'Monthly', ['June', 'July'], dated: false);
        $this->price($school, $year, $this->level($school, 'Grade 7'), $monthly);

        $grades = collect($this->get($school->url('online-admission'))->inertiaProps('years.0.levels'))
            ->flatMap(fn ($level) => $level['gradeLevels'])
            ->keyBy('name');

        $this->assertSame([$cash->id, $quarterly->id], $grades['Grade 7']['planIds']);
        $this->assertSame([$cash->id], $grades['Grade 8']['planIds']);

        // Grade 8's only plan loses a due date: Grade 8 is no longer offered at all.
        $this->within($school, fn () => $year->planPayments()->where('plan_payment_id', $cash->payments()->first()->id)->delete());

        $grades = collect($this->get($school->url('online-admission'))->inertiaProps('years.0.levels'))
            ->flatMap(fn ($level) => $level['gradeLevels'])
            ->keyBy('name');

        $this->assertSame(['Grade 7'], $grades->keys()->all());
        $this->assertSame([$quarterly->id], $grades['Grade 7']['planIds']);
    }

    public function test_the_price_list_matches_what_the_school_set(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $grade7 = $this->level($school, 'Grade 7');
        $this->price($school, $year, $grade7, $cash, 250000, 'Books', upfront: true);
        $this->openAdmission($school, $year);

        $page = $this->get($school->url('online-admission'))->inertiaProps('years.0');
        $fees = $page['fees'][$grade7->id];

        $this->assertSame(['Books', 'Tuition'], collect($fees['rows'])->pluck('label')->all());
        $this->assertFalse($fees['rows'][0]['splitAcrossPayments']);
        $this->assertSame(250000, $fees['prices'][$fees['rows'][0]['key']][$cash->id]);
        $this->assertSame('Cash', collect($page['plans'])->firstWhere('id', $cash->id)['name']);
    }

    public function test_a_complete_application_is_saved_emailed_and_shows_its_reference(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);
        $usersBefore = User::count();

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['nickname' => '  Jun  ']))
            ->assertSessionHasNoErrors()
            ->assertRedirect($school->url('online-admission/received'));

        $application = $this->within($school, fn () => Application::sole());

        $this->assertSame("{$school->prefix}-A2026-00001", $application->reference);
        $this->assertSame(ApplicationStatus::Submitted, $application->status);
        $this->assertSame($cash->id, $application->payment_plan_id);
        $this->assertSame($this->level($school, 'Grade 7')->id, $application->grade_level_id);
        $this->assertSame('Juan Santos', $application->studentName());
        $this->assertSame('maria.santos@example.com', $application->guardian_email);
        $this->assertSame('Jun', $application->answers['nickname']);
        $this->assertSame($usersBefore, User::count(), 'Applying must not create an account.');

        Mail::assertSent(ApplicationReceived::class, fn (ApplicationReceived $mail) => $mail->hasTo('maria.santos@example.com')
            && $mail->application->is($application));

        $this->get($school->url('online-admission/received'))
            ->assertInertia(fn ($page) => $page
                ->component('Admission/Received')
                ->where('application.reference', $application->reference)
                ->where('application.studentName', 'Juan Santos'));

        // The next one in the year takes the next number.
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['fn' => 'Ana']));
        $this->assertSame("{$school->prefix}-A2026-00002", $this->within($school, fn () => Application::latest('id')->first()->reference));
    }

    public function test_the_received_page_shows_nothing_when_opened_again(): void
    {
        [$school] = $this->admissionSchool();

        $this->get($school->url('online-admission/received'))->assertRedirect($school->url('online-admission'));
    }

    public function test_missing_answers_an_invalid_email_and_a_future_birthdate_are_refused(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, [
            'fn' => '',
            'guardian_email' => 'not an email',
            'birthdate' => now()->addDay()->toDateString(),
        ]))->assertSessionHasErrors(['answers.fn', 'answers.guardian_email', 'answers.birthdate']);

        $this->post($school->url('online-admission'), $this->application($school, $year, null))
            ->assertSessionHasErrors('payment_plan_id');

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['student_type' => 'returning']))
            ->assertSessionHasErrors('answers.student_type');

        $this->assertSame(0, $this->within($school, fn () => Application::count()));
    }

    public function test_a_grade_level_outside_the_level_chosen_or_not_offered_is_refused(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);
        $grade1 = $this->level($school, 'Grade 1');

        // Grade 1 is not under Junior High School.
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['program_id' => $grade1->id]))
            ->assertSessionHasErrors('answers.program_id');

        $this->within($school, fn () => $this->level($school, 'Grade 7')->update(['archived_at' => now()]));

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash))
            ->assertSessionHasErrors('answers.program_id');
    }

    public function test_with_privacy_text_the_parent_must_agree_and_the_time_is_kept(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);
        $this->within($school, fn () => $school->update(['admission_privacy_text' => 'We keep your details safe.']));

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash))
            ->assertSessionHasErrors('privacy_accepted');
        $this->post($school->url('online-admission'), ['privacy_accepted' => false] + $this->application($school, $year, $cash))
            ->assertSessionHasErrors('privacy_accepted');

        $this->assertSame(0, $this->within($school, fn () => Application::count()));

        $this->freezeSecond();
        $this->post($school->url('online-admission'), ['privacy_accepted' => true] + $this->application($school, $year, $cash))
            ->assertSessionHasNoErrors();

        $this->assertTrue(now()->equalTo($this->within($school, fn () => Application::sole()->privacy_accepted_at)));
    }

    public function test_without_privacy_text_no_agreement_is_asked_or_kept(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);

        $this->post($school->url('online-admission'), ['privacy_accepted' => true] + $this->application($school, $year, $cash))
            ->assertSessionHasNoErrors();

        $this->assertNull($this->within($school, fn () => Application::sole()->privacy_accepted_at));
    }

    public function test_with_staff_picking_the_plan_none_is_asked_or_kept(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);
        $this->within($school, fn () => $school->update(['admission_parents_pick_plan' => false]));

        $this->get($school->url('online-admission'))
            ->assertInertia(fn ($page) => $page->where('parentsPickPlan', false)->where('years.0.plans', []));

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash))
            ->assertSessionHasNoErrors();

        $this->assertNull($this->within($school, fn () => Application::sole()->payment_plan_id));
    }

    public function test_the_parent_picks_a_size_of_each_thing_sold_in_sizes_and_it_is_kept(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);
        [$small, $medium] = $this->uniformIn($school, $year, $cash);
        $gradeSeven = $this->level($school, 'Grade 7')->id;

        $this->get($school->url('online-admission'))
            ->assertInertia(fn ($page) => $page->where("years.0.fees.{$gradeSeven}.rows.1.optionId", $small->id));

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash))
            ->assertSessionHasErrors(["sizes.{$small->fee_item_id}" => 'Choose a size of Uniform.']);

        // A size that is not one of this thing's is no answer either.
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash) + ['sizes' => [$small->fee_item_id => 999_999]])
            ->assertSessionHasErrors("sizes.{$small->fee_item_id}");

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash) + ['sizes' => [$small->fee_item_id => $medium->id]])
            ->assertSessionHasNoErrors();

        $application = $this->within($school, fn () => Application::sole());
        $this->assertSame([$small->fee_item_id => $medium->id], $application->sizes);

        // Shown with what the family applied for.
        $applyingFor = collect($this->actingAs($this->admin($school))
            ->get($school->url("applicants/{$application->id}"))
            ->inertiaProps('groups'))->firstWhere('key', 'system');
        $this->assertSame('Medium', collect($applyingFor['answers'])->firstWhere('label', 'Uniform')['value']);
    }

    public function test_a_thing_with_only_one_size_is_not_asked_and_takes_that_size(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);
        [$small] = $this->uniformIn($school, $year, $cash);

        $books = $this->within($school, function () use ($school, $year, $cash) {
            $item = FeeItem::query()->create(['school_id' => $school->id, 'name' => 'Books']);
            $option = $item->options()->create(['school_id' => $school->id, 'name' => 'Set', 'price_centavos' => 1_500_00, 'position' => 0]);
            $schedule = FeeSchedule::query()
                ->where('school_year_id', $year->id)
                ->where('grade_level_id', $this->level($school, 'Grade 7')->id)
                ->sole();
            $row = $schedule->items()->create(['school_id' => $school->id, 'fee_item_id' => $item->id, 'fee_item_option_id' => $option->id]);
            $row->prices()->create(['school_id' => $school->id, 'payment_plan_id' => $cash->id, 'price_centavos' => 1_500_00]);

            return $option;
        });

        // Only the uniform is answered; Books has one size, so nothing is asked of it.
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash) + ['sizes' => [$small->fee_item_id => $small->id]])
            ->assertSessionHasNoErrors();

        $kept = $this->within($school, fn () => Application::sole()->sizes);
        $expected = [$books->fee_item_id => $books->id, $small->fee_item_id => $small->id];
        ksort($kept);
        ksort($expected);

        $this->assertSame($expected, $kept);
    }

    public function test_with_staff_picking_the_plan_no_size_is_asked_or_kept(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);
        [$small] = $this->uniformIn($school, $year, $cash);
        $this->within($school, fn () => $school->update(['admission_parents_pick_plan' => false]));

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash) + ['sizes' => [$small->fee_item_id => $small->id]])
            ->assertSessionHasNoErrors();

        $this->assertNull($this->within($school, fn () => Application::sole()->sizes));
    }

    public function test_a_form_left_open_after_admission_closed_is_refused(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);
        $this->get($school->url('online-admission'));

        $this->within($school, fn () => $year->update(['admission_open' => false]));

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash))
            ->assertSessionHasErrors([SubmitApplicationRequest::FORM_ERROR => SubmitApplicationRequest::CLOSED]);

        $this->assertSame(0, $this->within($school, fn () => Application::count()));
    }

    public function test_sending_many_times_from_one_place_is_eventually_refused(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);

        for ($sent = 0; $sent < 10; $sent++) {
            $this->post($school->url('online-admission'), $this->application($school, $year, $cash))->assertSessionHasNoErrors();
        }

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash))
            ->assertSessionHasErrors(SubmitApplicationRequest::FORM_ERROR);

        $this->assertSame(10, $this->within($school, fn () => Application::count()));
    }

    public function test_failed_sends_do_not_count_towards_the_hourly_limit(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);

        for ($tries = 0; $tries < 15; $tries++) {
            $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['fn' => '']))
                ->assertSessionHasErrors('answers.fn');
        }

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash))->assertSessionHasNoErrors();
        $this->assertSame(1, $this->within($school, fn () => Application::count()));
    }

    public function test_an_application_lands_with_the_school_whose_address_was_used(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);

        $other = $this->school(['subdomain' => 'other', 'prefix' => 'OT']);
        $this->within($other, fn () => $other->update(['status' => SchoolStatus::Active]));

        // The first school's year and grade level, sent to the other school's address.
        $this->post($other->url('online-admission'), $this->application($school, $year, $cash))
            ->assertSessionHasErrors(SubmitApplicationRequest::FORM_ERROR);

        $this->assertSame(0, Application::withoutGlobalScopes()->count());
    }

    public function test_the_address_is_picked_step_by_step_and_checked_from_the_barangay_up(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->completeYear($school, $year);
        $this->openAdmission($school, $year);
        $this->places();

        $this->getJson($school->url('online-admission/places'))->assertJsonPath('places.0.name', 'Region VII');
        $this->getJson($school->url('online-admission/places?region=0700000000'))
            ->assertJsonPath('places', [
                ['code' => '0702200000', 'name' => 'Cebu'],
                ['code' => 'independent', 'name' => 'Independent cities'],
            ]);
        $this->getJson($school->url('online-admission/places?region=0700000000&province=independent'))
            ->assertJsonPath('places.0.name', 'City of Cebu');
        $this->getJson($school->url('online-admission/places?region=0700000000&province=0702200000'))
            ->assertJsonPath('places.0.name', 'Danao City');
        $this->getJson($school->url('online-admission/places?city=0730600000'))
            ->assertJsonPath('places.0.name', 'Lahug');

        $address = ['region' => '0700000000', 'province' => 'independent', 'city' => '0730600000', 'barangay' => '0730600001', 'street' => '12 Gorordo Ave'];

        // Danao's barangay under Cebu City does not add up.
        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['address' => ['barangay' => '0702201001'] + $address]))
            ->assertSessionHasErrors('answers.address');

        $this->post($school->url('online-admission'), $this->application($school, $year, $cash, ['address' => $address]))
            ->assertSessionHasNoErrors();

        $kept = $this->within($school, fn () => Application::sole()->answers['address']);
        $this->assertSame('City of Cebu', $kept['city']['name']);
        $this->assertSame('Lahug', $kept['barangay']['name']);
        $this->assertNull($kept['province']);
        $this->assertSame('12 Gorordo Ave', $kept['street']);
    }

    /** Enough of Region VII to walk both ways down: through a province, and to an independent city. */
    private function places(): void
    {
        PsgcArea::query()->insert([
            ['code' => '0700000000', 'name' => 'Region VII', 'level' => 'Reg', 'parent_code' => null, 'city_code' => null],
            ['code' => '0702200000', 'name' => 'Cebu', 'level' => 'Prov', 'parent_code' => '0700000000', 'city_code' => null],
            ['code' => '0702201000', 'name' => 'Danao City', 'level' => 'City', 'parent_code' => '0702200000', 'city_code' => null],
            ['code' => '0702201001', 'name' => 'Poblacion', 'level' => 'Bgy', 'parent_code' => '0702201000', 'city_code' => '0702201000'],
            ['code' => '0730600000', 'name' => 'City of Cebu', 'level' => 'City', 'parent_code' => '0700000000', 'city_code' => null],
            ['code' => '0730600001', 'name' => 'Lahug', 'level' => 'Bgy', 'parent_code' => '0730600000', 'city_code' => '0730600000'],
        ]);
    }

    /**
     * A uniform in Small and Medium on Grade 7's list, priced on the plan.
     *
     * @return list<FeeItemOption>
     */
    private function uniformIn(School $school, SchoolYear $year, PaymentPlan $plan): array
    {
        return $this->within($school, function () use ($school, $year, $plan) {
            $uniform = FeeItem::query()->create(['school_id' => $school->id, 'name' => 'Uniform']);
            $schedule = FeeSchedule::query()
                ->where('school_year_id', $year->id)
                ->where('grade_level_id', $this->level($school, 'Grade 7')->id)
                ->sole();

            $options = [];

            foreach (['Small' => 500_00, 'Medium' => 550_00] as $name => $centavos) {
                $option = $uniform->options()->create(['school_id' => $school->id, 'name' => $name, 'price_centavos' => $centavos, 'position' => count($options)]);
                $row = $schedule->items()->create(['school_id' => $school->id, 'fee_item_id' => $uniform->id, 'fee_item_option_id' => $option->id]);
                $row->prices()->create(['school_id' => $school->id, 'payment_plan_id' => $plan->id, 'price_centavos' => $centavos]);
                $options[] = $option;
            }

            return $options;
        });
    }
}
