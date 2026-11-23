<?php

namespace Tests\Feature;

use App\Admission\ProvisionAdmissionForm;
use App\Dashboard\GettingStarted;
use App\Enums\AdmissionFieldType;
use App\Enums\DiscountKind;
use App\Enums\PaymentMode;
use App\Enums\SetupStep;
use App\Models\FeeItem;
use App\Models\PaymentPlan;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesStaff;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The School Admin's "Getting started" list on the dashboard.
 *
 * Each step is done, and undone, through the screen that really does it,
 * the way the admin would. A tick here is evidence that doing the real
 * thing ticks it, not merely that the right row makes it say so.
 */
class GettingStartedChecklistTest extends TestCase
{
    use ManagesStaff, RefreshDatabase, SetsUpAdmission, SetsUpSchools;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');
    }

    /**
     * The list as the dashboard hands it to this person.
     *
     * @return array<string, mixed>|null
     */
    private function checklist(School $school, User $user): ?array
    {
        return $this->actingAs($user)->get($school->url())->assertOk()->inertiaProps('gettingStarted');
    }

    /**
     * One step of the list, found by its key.
     *
     * @return array<string, mixed>
     */
    private function step(School $school, User $user, string $key): array
    {
        return collect($this->checklist($school, $user)['steps'])->firstWhere('key', $key);
    }

    private function isDone(School $school, User $user, string $key): bool
    {
        return $this->step($school, $user, $key)['done'];
    }

    /**
     * Whether each part of a step is done, by the part's label.
     *
     * @return array<string, bool>
     */
    private function parts(School $school, User $user, string $key): array
    {
        return collect($this->step($school, $user, $key)['parts'])->pluck('done', 'label')->all();
    }

    /**
     * A school whose admin pressed Skip for now on the sections step, then
     * finished setup.
     *
     * @return array{0: School, 1: User}
     */
    private function schoolThatSkippedSections(): array
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Sections);

        $this->actingAs($admin)
            ->post($school->url('setup/sections'), ['sections' => [], 'skipped' => true])
            ->assertRedirect($school->url('setup/finish'));

        $this->actingAs($admin)->post($school->url('setup/finish'));

        return [$school->fresh(), $admin];
    }

    private function addItem(School $school, User $admin, string $name = 'Tuition'): FeeItem
    {
        $this->actingAs($admin)->post($school->url('fees/items'), ['items' => [[
            'id' => null,
            'name' => $name,
            'fee_category_id' => null,
            'base_price_centavos' => 100000,
            'options' => [],
        ]]])->assertSessionHasNoErrors();

        return $this->within($school, fn () => $school->feeItems()->where('name', $name)->sole());
    }

    /**
     * @param  list<string>  $payments
     */
    private function addPlan(School $school, User $admin, string $name = 'Cash', array $payments = ['Full payment']): PaymentPlan
    {
        $this->actingAs($admin)->post($school->url('fees/plans'), ['plans' => [[
            'id' => null,
            'name' => $name,
            'payments' => array_map(fn (string $payment) => ['id' => null, 'name' => $payment], $payments),
        ]]])->assertSessionHasNoErrors();

        return $this->within($school, fn () => $school->paymentPlans()->with('payments')->where('name', $name)->sole());
    }

    /**
     * Due dates for the running year, as the payment plans screen sends
     * them: each plan touched, sent back whole, with its payments' dates.
     *
     * @param  array<int, string|null>  $dates  by payment id; null clears one
     */
    private function dueDates(School $school, User $admin, array $dates): void
    {
        $plans = $this->within($school, fn () => $school->paymentPlans()
            ->with('payments')
            ->whereHas('payments', fn ($query) => $query->whereKey(array_keys($dates)))
            ->get());

        $this->actingAs($admin)->post($school->url('fees/plans'), [
            'school_year_id' => $this->runningYear($school)->id,
            'plans' => $plans->map(fn (PaymentPlan $plan) => [
                'id' => $plan->id,
                'name' => $plan->name,
                'payments' => $plan->payments->map(fn ($payment) => [
                    'id' => $payment->id,
                    'name' => $payment->name,
                    'due_on' => array_key_exists($payment->id, $dates)
                        ? $dates[$payment->id]
                        : $this->dateNow($school, $payment->id),
                ])->values()->all(),
            ])->values()->all(),
        ])->assertSessionHasNoErrors();
    }

    /** A payment's date as it stands, so a plan sent back whole keeps the dates it was not asked to change. */
    private function dateNow(School $school, int $paymentId): ?string
    {
        return $this->within($school, fn () => $this->runningYear($school)->planPayments()
            ->where('plan_payment_id', $paymentId)
            ->first()?->due_on?->toDateString());
    }

    /**
     * Prices for the running year, as the schedule of fees sends them: one
     * row per grade level, priced on one plan. Null clears a price.
     *
     * @param  array<int, int|null>  $prices  by grade level id
     */
    private function prices(School $school, User $admin, FeeItem $item, PaymentPlan $plan, array $prices): void
    {
        $this->actingAs($admin)->post($school->url('fees/schedule'), [
            'school_year_id' => $this->runningYear($school)->id,
            'rows' => collect($prices)->map(fn (?int $centavos, int $levelId) => [
                'grade_level_id' => $levelId,
                'fee_item_id' => $item->id,
                'fee_item_option_id' => null,
                'remove' => false,
                'prices' => [$plan->id => $centavos],
            ])->values()->all(),
        ])->assertSessionHasNoErrors();
    }

    /**
     * @return list<int>
     */
    private function levelsInUse(School $school): array
    {
        return $this->within($school, fn () => $school->gradeLevels()->inUse()->pluck('grade_levels.id')->all());
    }

    /**
     * The admission form as the builder was just shown it, ready to post
     * back unchanged.
     *
     * @return array{version: string, groups: list<array<string, mixed>>}
     */
    private function builder(School $school, User $admin): array
    {
        $page = $this->actingAs($admin)->get($school->url('admission/form'))->assertOk()->inertiaProps();

        return ['version' => $page['version'], 'groups' => $page['groups']];
    }

    /**
     * The running year's sections, saved the way the sections screen saves
     * them.
     *
     * @param  list<array<string, mixed>>  $sections
     */
    private function saveSections(School $school, User $admin, array $sections): void
    {
        $yearId = $this->runningYear($school)->id;

        $this->actingAs($admin)
            ->post($school->url("sections/{$yearId}"), $this->sectionsPayload($school, $yearId, $sections))
            ->assertSessionHasNoErrors();
    }

    private function section(School $school, SchoolYear $year, int $gradeLevelId, string $name, ?User $adviser = null): void
    {
        $this->within($school, fn () => Section::factory()->create([
            'school_id' => $school->id,
            'school_year_id' => $year->id,
            'grade_level_id' => $gradeLevelId,
            'name' => $name,
            'adviser_id' => $adviser?->id,
        ]));
    }

    /**
     * How many queries building the list takes, the way the dashboard
     * builds it: a fresh school and person, with the school's team set.
     */
    private function queriesFor(School $school, User $admin): int
    {
        return $this->within($school, function () use ($school, $admin) {
            setPermissionsTeamId($school->id);
            $school = $school->fresh();
            $admin = $admin->fresh();

            DB::flushQueryLog();
            DB::enableQueryLog();
            app(GettingStarted::class)->for($school, $admin);
            DB::disableQueryLog();

            return count(DB::getQueryLog());
        });
    }

    // ------------------------------------------------------- who sees it

    public function test_the_school_admin_sees_five_steps_once_setup_is_finished(): void
    {
        [$school, $admin] = $this->admissionSchool();

        $list = $this->checklist($school, $admin);

        $this->assertFalse($list['hidden']);
        $this->assertSame($school->url('getting-started/hide'), $list['hideUrl']);
        $this->assertSame($school->url('getting-started/show'), $list['showUrl']);
        $this->assertSame(['staff', 'fees', 'discounts', 'payment', 'admission'], array_column($list['steps'], 'key'));
        $this->assertSame(0, $list['doneCount']);
        $this->assertSame(5, $list['total']);

        $this->assertSame([
            'key' => 'staff',
            'title' => 'Invite your staff',
            'description' => 'Check the roles first: Registrar, Cashier and Teacher are ready to use, and you can add your own. Then invite each person and give them their roles.',
            'url' => $school->url('roles?from=getting-started'),
            'done' => false,
            'parts' => [
                ['label' => 'Roles checked', 'done' => false, 'url' => $school->url('roles?from=getting-started')],
                ['label' => 'Staff invited', 'done' => false, 'url' => $school->url('staff/invite')],
            ],
        ], $list['steps'][0]);

        $this->assertSame([
            ['label' => 'Fee items', 'done' => false, 'url' => $school->url('fees/items')],
            ['label' => 'Payment plans and their due dates', 'done' => false, 'url' => $school->url('fees/plans')],
            ['label' => 'Schedule of fees for every grade level', 'done' => false, 'url' => $school->url('fees/schedule')],
        ], $list['steps'][1]['parts']);

        $this->assertSame([
            ['label' => 'Admission form saved', 'done' => false, 'url' => $school->url('admission/form')],
            ['label' => 'Privacy text written', 'done' => false, 'url' => $school->url('admission')],
            ['label' => 'Admission open for a school year', 'done' => false, 'url' => $school->url('admission')],
        ], $list['steps'][4]['parts']);
    }

    public function test_nobody_but_a_school_admin_gets_the_list(): void
    {
        [$school] = $this->admissionSchool();

        $this->assertNull($this->checklist($school, $this->staffWith($school, 'Registrar')));
        $this->assertNull($this->checklist($school, $this->staffWith($school, 'Teacher')));
        $this->assertNull($this->checklist($school, User::factory()->create(['school_id' => $school->id])));
    }

    public function test_the_done_count_counts_whole_steps_and_not_their_parts(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $tuition = $this->addItem($school, $admin);

        $this->actingAs($admin)
            ->post($school->url('settings/payment'), ['mode' => PaymentMode::AcademePortal->value])
            ->assertSessionHasNoErrors();

        $this->actingAs($admin)->post($school->url('fees/discounts'), ['discounts' => [[
            'id' => null,
            'name' => 'Sibling',
            'kind' => DiscountKind::Percentage->value,
            'amount' => 10_00,
            'fee_item_ids' => [$tuition->id],
        ]]])->assertSessionHasNoErrors();

        // Two of admission's three parts and one of the fees' three: neither step is done.
        $this->actingAs($admin)
            ->post($school->url('admission/form'), $this->builder($school, $admin))
            ->assertSessionHasNoErrors();
        $this->actingAs($admin)
            ->post($school->url('admission'), ['privacy_text' => 'We keep it safe.', 'parents_pick_plan' => true])
            ->assertSessionHasNoErrors();

        $list = $this->checklist($school, $admin);
        $this->assertSame(2, $list['doneCount']);
        $this->assertSame(5, $list['total']);

        $cash = $this->addPlan($school, $admin);
        $this->dueDates($school, $admin, [$cash->payments[0]->id => '2026-06-15']);
        $this->prices($school, $admin, $tuition, $cash, array_fill_keys($this->levelsInUse($school), 1_900_000));

        $list = $this->checklist($school, $admin);
        $this->assertTrue(collect($list['steps'])->firstWhere('key', 'fees')['done']);
        $this->assertSame(3, $list['doneCount']);
        $this->assertSame(5, $list['total']);
    }

    public function test_a_school_with_no_running_year_still_gets_a_list_with_nothing_priced(): void
    {
        $school = $this->openSchool();
        $admin = $this->person($school, [School::ADMIN_ROLE]);
        $school->update(['sections_skipped_at' => now()]);

        $this->assertSame([
            'Fee items' => false,
            'Payment plans and their due dates' => false,
            'Schedule of fees for every grade level' => false,
        ], $this->parts($school, $admin, 'fees'));

        $this->assertSame([
            'Sections added' => false,
            'Every section has an adviser' => false,
        ], $this->parts($school, $admin, 'sections'));
    }

    // ------------------------------------------------------------- staff

    public function test_roles_tick_once_the_admin_says_they_work_and_staff_is_done_only_with_both_parts(): void
    {
        [$school, $admin] = $this->admissionSchool();

        $this->assertSame(['Roles checked' => false, 'Staff invited' => false], $this->parts($school, $admin, 'staff'));

        $this->actingAs($admin)->post($school->url('roles/checked'))->assertRedirect($school->url('roles'));

        $this->assertSame(['Roles checked' => true, 'Staff invited' => false], $this->parts($school, $admin, 'staff'));
        $this->assertFalse($this->isDone($school, $admin, 'staff'));

        $this->staffWith($school, 'Cashier');

        $this->assertTrue($this->isDone($school, $admin, 'staff'));
    }

    public function test_from_getting_started_the_roles_page_keeps_its_button_and_leads_back_to_the_dashboard(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $school->update(['roles_checked_at' => now()]);

        $this->actingAs($admin)->get($school->url('roles'))
            ->assertInertia(fn ($page) => $page->where('checked', true)->where('fromGettingStarted', false));

        $this->actingAs($admin)->get($school->url('roles?from=getting-started'))
            ->assertInertia(fn ($page) => $page
                ->where('fromGettingStarted', true)
                ->where('checkedUrl', $school->url('roles/checked?from=getting-started')));

        $this->actingAs($admin)
            ->post($school->url('roles/checked?from=getting-started'))
            ->assertRedirect($school->url());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function roleChanges(): array
    {
        return ['creating one' => ['create'], 'changing one' => ['update'], 'removing one' => ['remove']];
    }

    #[DataProvider('roleChanges')]
    public function test_creating_changing_or_removing_a_role_ticks_roles_too(string $how): void
    {
        [$school, $admin] = $this->admissionSchool();
        $cashier = $this->role($school, 'Cashier');

        $response = match ($how) {
            'create' => $this->actingAs($admin)->post($school->url('roles'), ['name' => 'Librarian', 'permissions' => []]),
            'update' => $this->actingAs($admin)->post($school->url("roles/{$cashier->id}"), ['name' => 'Cashier', 'permissions' => []]),
            'remove' => $this->actingAs($admin)->post($school->url("roles/{$cashier->id}/remove")),
        };
        $response->assertSessionHasNoErrors();

        $this->assertTrue($this->parts($school, $admin, 'staff')['Roles checked']);
    }

    public function test_staff_ticks_once_someone_is_invited_and_unticks_when_they_are_deactivated(): void
    {
        [$school, $admin] = $this->admissionSchool();

        $this->actingAs($admin)->post($school->url('staff'), [
            'name' => 'Ana Reyes',
            'email' => 'ana@example.com',
            'roles' => [$this->role($school, 'Cashier')->id],
        ])->assertSessionHasNoErrors();

        // Invited, not joined yet: inviting was the step.
        $ana = User::query()->where('email', 'ana@example.com')->sole();
        $this->assertTrue($ana->hasNotJoined());
        $this->assertTrue($this->parts($school, $admin, 'staff')['Staff invited']);

        $this->actingAs($admin)->post($school->url("staff/{$ana->id}/deactivate"))->assertSessionHasNoErrors();

        $this->assertFalse($this->parts($school, $admin, 'staff')['Staff invited']);
    }

    public function test_the_founding_admin_alone_does_not_tick_staff_but_a_second_admin_does(): void
    {
        [$school, $founder] = $this->admissionSchool();

        $this->assertFalse($this->parts($school, $founder, 'staff')['Staff invited']);

        $second = $this->staffWith($school, School::ADMIN_ROLE);

        // Both admins see the same tick.
        $this->assertTrue($this->parts($school, $founder, 'staff')['Staff invited']);
        $this->assertTrue($this->parts($school, $second, 'staff')['Staff invited']);
    }

    public function test_staff_leaves_out_the_founding_admin_and_not_whoever_is_looking(): void
    {
        [$school, $founder] = $this->admissionSchool();
        $second = $this->staffWith($school, School::ADMIN_ROLE);

        $this->actingAs($second)->post($school->url("staff/{$founder->id}/deactivate"))->assertSessionHasNoErrors();
        $this->assertTrue($founder->fresh()->isDeactivated());

        // The second admin is someone besides the founder, still active, so the step stays done for them.
        $this->assertTrue($this->parts($school, $second, 'staff')['Staff invited']);
    }

    // -------------------------------------------------------------- fees

    public function test_fee_items_tick_and_untick_when_the_only_one_is_hidden(): void
    {
        [$school, $admin] = $this->admissionSchool();

        $tuition = $this->addItem($school, $admin);
        $this->assertTrue($this->parts($school, $admin, 'fees')['Fee items']);

        // A price list relies on it, so removing it hides it rather than deleting it.
        $cash = $this->addPlan($school, $admin);
        $this->prices($school, $admin, $tuition, $cash, [$this->levelsInUse($school)[0] => 1_900_000]);
        $this->actingAs($admin)->post($school->url("fees/items/{$tuition->id}/remove"))->assertSessionHasNoErrors();

        $this->assertNotNull($this->within($school, fn () => $tuition->fresh()->hidden_at));
        $this->assertFalse($this->parts($school, $admin, 'fees')['Fee items']);
    }

    public function test_payment_plans_tick_once_every_payment_has_a_due_date_and_untick_when_one_is_cleared(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $quarterly = $this->addPlan($school, $admin, 'Quarterly', ['Q1', 'Q2']);
        [$q1, $q2] = $quarterly->payments->modelKeys();

        $this->assertFalse($this->parts($school, $admin, 'fees')['Payment plans and their due dates']);

        $this->dueDates($school, $admin, [$q1 => '2026-06-15', $q2 => null]);
        $this->assertFalse($this->parts($school, $admin, 'fees')['Payment plans and their due dates']);

        $this->dueDates($school, $admin, [$q1 => '2026-06-15', $q2 => '2026-09-15']);
        $this->assertTrue($this->parts($school, $admin, 'fees')['Payment plans and their due dates']);

        // Every plan still offered counts, so a new plan with no dates unticks it.
        $cash = $this->addPlan($school, $admin);
        $this->assertFalse($this->parts($school, $admin, 'fees')['Payment plans and their due dates']);

        $this->actingAs($admin)->post($school->url("fees/plans/{$cash->id}/remove"))->assertSessionHasNoErrors();
        $this->assertTrue($this->parts($school, $admin, 'fees')['Payment plans and their due dates']);

        $this->dueDates($school, $admin, [$q1 => '2026-06-15', $q2 => null]);
        $this->assertFalse($this->parts($school, $admin, 'fees')['Payment plans and their due dates']);
    }

    public function test_the_schedule_ticks_once_every_grade_level_has_a_price_and_unticks_when_one_is_cleared(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $tuition = $this->addItem($school, $admin);
        $cash = $this->addPlan($school, $admin);
        $this->dueDates($school, $admin, [$cash->payments[0]->id => '2026-06-15']);

        $levels = $this->levelsInUse($school);
        $last = array_pop($levels);

        $this->prices($school, $admin, $tuition, $cash, array_fill_keys($levels, 1_900_000));
        $this->assertFalse($this->parts($school, $admin, 'fees')['Schedule of fees for every grade level']);

        $this->prices($school, $admin, $tuition, $cash, [$last => 1_900_000]);
        $this->assertTrue($this->parts($school, $admin, 'fees')['Schedule of fees for every grade level']);
        $this->assertTrue($this->isDone($school, $admin, 'fees'));

        // Cleared, not removed: the row stays on that grade level's list with no price on it.
        $this->prices($school, $admin, $tuition, $cash, [$last => null]);

        $this->assertTrue($this->within($school, fn () => $school->feeSchedules()->where('grade_level_id', $last)->whereHas('items')->exists()));
        $this->assertFalse($this->parts($school, $admin, 'fees')['Schedule of fees for every grade level']);
        $this->assertFalse($this->isDone($school, $admin, 'fees'));
    }

    // --------------------------------------------------- discounts, payment

    public function test_discount_types_tick_once_saved_and_untick_when_saved_empty(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $tuition = $this->addItem($school, $admin);

        $this->actingAs($admin)->post($school->url('fees/discounts'), ['discounts' => [[
            'id' => null,
            'name' => 'Sibling',
            'kind' => DiscountKind::Percentage->value,
            'amount' => 10_00,
            'fee_item_ids' => [$tuition->id],
        ]]])->assertSessionHasNoErrors();

        $this->assertTrue($this->isDone($school, $admin, 'discounts'));

        $this->actingAs($admin)->post($school->url('fees/discounts'), ['discounts' => []])->assertSessionHasNoErrors();

        $this->assertFalse($this->isDone($school, $admin, 'discounts'));
    }

    public function test_choosing_the_academe_portal_page_records_the_save_and_ticks_payment(): void
    {
        [$school, $admin] = $this->admissionSchool();

        // The Academe Portal page is already the starting choice, but nobody has made it yet.
        $this->assertSame(PaymentMode::AcademePortal, $school->payment_mode);
        $this->assertFalse($this->isDone($school, $admin, 'payment'));

        $this->actingAs($admin)
            ->post($school->url('settings/payment'), ['mode' => PaymentMode::AcademePortal->value])
            ->assertSessionHasNoErrors();

        $this->assertNotNull($school->fresh()->payment_settings_saved_at);
        $this->assertTrue($this->isDone($school, $admin, 'payment'));
    }

    public function test_saving_the_schools_own_payment_instructions_records_the_save_too(): void
    {
        [$school, $admin] = $this->admissionSchool();

        $this->actingAs($admin)->post($school->url('settings/payment'), [
            'mode' => PaymentMode::Instructions->value,
            'instructions' => 'Pay to our BDO account.',
            'recipients' => 'cashier@school.test',
            'methods' => [[
                'id' => null,
                'name' => 'BDO',
                'category' => (string) $this->within($school, fn () => $school->paymentCategories()->where('name', 'Bank Transfer')->sole()->id),
                'account_number' => '001234567890',
                'account_name' => 'Mabini National High School',
            ]],
        ])->assertSessionHasNoErrors();

        $this->assertNotNull($school->fresh()->payment_settings_saved_at);
        $this->assertTrue($this->isDone($school, $admin, 'payment'));
    }

    // ---------------------------------------------------------- admission

    public function test_saving_the_admission_form_ticks_it_and_saving_a_draft_does_not(): void
    {
        [$school, $admin] = $this->admissionSchool();

        $this->actingAs($admin)
            ->post($school->url('admission/form/draft'), $this->builder($school, $admin))
            ->assertSessionHasNoErrors();

        $this->assertNull($school->fresh()->admission_form_saved_at);
        $this->assertFalse($this->parts($school, $admin, 'admission')['Admission form saved']);

        // Saved live exactly as it came still counts: the admin has looked it over.
        $this->actingAs($admin)
            ->post($school->url('admission/form'), $this->builder($school, $admin))
            ->assertSessionHasNoErrors();

        $this->assertNotNull($school->fresh()->admission_form_saved_at);
        $this->assertTrue($this->parts($school, $admin, 'admission')['Admission form saved']);
    }

    public function test_privacy_text_ticks_when_written_and_unticks_when_emptied(): void
    {
        [$school, $admin] = $this->admissionSchool();

        $this->actingAs($admin)->post($school->url('admission'), [
            'privacy_text' => 'We use your answers only to process this application.',
            'parents_pick_plan' => true,
        ])->assertSessionHasNoErrors();

        $this->assertTrue($this->parts($school, $admin, 'admission')['Privacy text written']);

        $this->actingAs($admin)->post($school->url('admission'), [
            'privacy_text' => '   ',
            'parents_pick_plan' => true,
        ])->assertSessionHasNoErrors();

        $this->assertFalse($this->parts($school, $admin, 'admission')['Privacy text written']);
    }

    public function test_admission_is_done_only_while_all_three_parts_are_and_closing_it_unticks_the_step(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $this->completeYear($school, $year);

        $this->actingAs($admin)->post($school->url('admission/form'), $this->builder($school, $admin));
        $this->actingAs($admin)->post($school->url('admission'), ['privacy_text' => 'We keep it safe.', 'parents_pick_plan' => true]);
        $this->assertFalse($this->isDone($school, $admin, 'admission'));

        $this->actingAs($admin)
            ->post($school->url("admission/years/{$year->id}"), ['open' => true])
            ->assertSessionHasNoErrors();

        $this->assertTrue($this->parts($school, $admin, 'admission')['Admission open for a school year']);
        $this->assertTrue($this->isDone($school, $admin, 'admission'));

        $this->actingAs($admin)->post($school->url("admission/years/{$year->id}"), ['open' => false]);

        $this->assertFalse($this->parts($school, $admin, 'admission')['Admission open for a school year']);
        $this->assertFalse($this->isDone($school, $admin, 'admission'));
    }

    // ----------------------------------------------------------- sections

    public function test_the_sections_step_appears_after_skipping_sections_during_setup(): void
    {
        [$school, $admin] = $this->schoolThatSkippedSections();

        $this->assertNotNull($school->sections_skipped_at);

        $list = $this->checklist($school, $admin);

        $this->assertSame(['staff', 'fees', 'discounts', 'payment', 'admission', 'sections'], array_column($list['steps'], 'key'));
        $this->assertSame(6, $list['total']);
        $this->assertSame([
            'key' => 'sections',
            'title' => 'Add sections and pick advisers',
            'description' => 'You skipped sections during setup. Add them for this school year and give each one an adviser.',
            'url' => $school->url('sections'),
            'done' => false,
            'parts' => [
                ['label' => 'Sections added', 'done' => false, 'url' => $school->url('sections')],
                ['label' => 'Every section has an adviser', 'done' => false, 'url' => $school->url('sections')],
            ],
        ], $list['steps'][5]);
    }

    public function test_saving_sections_during_setup_leaves_the_sections_step_out(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Sections);
        $grade7 = $this->level($school, 'Grade 7');

        $this->actingAs($admin)->post($school->url('setup/sections'), [
            'sections' => [['id' => null, 'grade_level_id' => $grade7->id, 'name' => 'Rizal']],
        ])->assertRedirect($school->url('setup/finish'));

        // Going back and pressing Skip keeps the section saved, so there is nothing to be reminded of.
        $rizal = $this->within($school, fn () => Section::query()->sole());

        $this->actingAs($admin)->post($school->url('setup/sections'), [
            'sections' => [['id' => $rizal->id, 'grade_level_id' => $grade7->id, 'name' => 'Rizal']],
            'skipped' => true,
        ])->assertRedirect($school->url('setup/finish'));

        $this->actingAs($admin)->post($school->url('setup/finish'));

        $this->assertNull($school->fresh()->sections_skipped_at);
        $this->assertSame(5, $this->checklist($school, $admin)['total']);
    }

    public function test_going_back_and_adding_sections_after_skipping_takes_the_step_away(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Sections);
        $grade7 = $this->level($school, 'Grade 7');

        $this->actingAs($admin)->post($school->url('setup/sections'), ['sections' => [], 'skipped' => true]);
        $this->assertNotNull($school->fresh()->sections_skipped_at);

        $this->actingAs($admin)->post($school->url('setup/sections'), [
            'sections' => [['id' => null, 'grade_level_id' => $grade7->id, 'name' => 'Rizal']],
        ])->assertRedirect($school->url('setup/finish'));

        $this->actingAs($admin)->post($school->url('setup/finish'));

        $this->assertNull($school->fresh()->sections_skipped_at);
        $this->assertNotContains('sections', array_column($this->checklist($school, $admin)['steps'], 'key'));
    }

    public function test_sections_tick_as_they_are_added_and_given_advisers_and_untick_when_an_adviser_is_cleared(): void
    {
        [$school, $admin] = $this->schoolThatSkippedSections();
        $grade7 = $this->level($school, 'Grade 7');
        $teacher = $this->staffWith($school, 'Teacher');

        $this->saveSections($school, $admin, [
            ['id' => null, 'grade_level_id' => $grade7->id, 'name' => 'Rizal', 'adviser_id' => null],
        ]);

        $this->assertSame([
            'Sections added' => true,
            'Every section has an adviser' => false,
        ], $this->parts($school, $admin, 'sections'));

        $rizal = $this->within($school, fn () => Section::query()->sole());

        $this->saveSections($school, $admin, [
            ['id' => $rizal->id, 'grade_level_id' => $grade7->id, 'name' => 'Rizal', 'adviser_id' => $teacher->id],
        ]);

        $this->assertTrue($this->isDone($school, $admin, 'sections'));

        $this->saveSections($school, $admin, [
            ['id' => $rizal->id, 'grade_level_id' => $grade7->id, 'name' => 'Rizal', 'adviser_id' => null],
        ]);

        $this->assertFalse($this->parts($school, $admin, 'sections')['Every section has an adviser']);
        $this->assertFalse($this->isDone($school, $admin, 'sections'));
    }

    public function test_only_sections_of_the_running_year_under_grade_levels_in_use_count(): void
    {
        [$school, $admin] = $this->schoolThatSkippedSections();
        $grade7 = $this->level($school, 'Grade 7');
        $grade10 = $this->level($school, 'Grade 10');
        $teacher = $this->staffWith($school, 'Teacher');

        // Next year's sections are not this year's.
        $this->section($school, $this->upcomingYear($school), $grade7->id, 'Rizal', $teacher);

        $this->assertSame([
            'Sections added' => false,
            'Every section has an adviser' => false,
        ], $this->parts($school, $admin, 'sections'));

        // A section with no adviser, set aside when its grade level is archived.
        $this->saveSections($school, $admin, [
            ['id' => null, 'grade_level_id' => $grade10->id, 'name' => 'Mabini', 'adviser_id' => null],
        ]);
        $this->assertTrue($this->parts($school, $admin, 'sections')['Sections added']);

        $this->actingAs($admin)
            ->post($school->url("grade-levels/levels/{$grade10->id}/archive"))
            ->assertSessionHasNoErrors();

        $this->assertSame([
            'Sections added' => false,
            'Every section has an adviser' => false,
        ], $this->parts($school, $admin, 'sections'));

        // An advised section in use ticks both parts. The archived one, kept without an adviser, does not hold them back.
        $this->saveSections($school, $admin, [
            ['id' => null, 'grade_level_id' => $grade7->id, 'name' => 'Bonifacio', 'adviser_id' => $teacher->id],
        ]);

        $this->assertNull($this->within($school, fn () => Section::query()->where('name', 'Mabini')->sole()->adviser_id));
        $this->assertTrue($this->isDone($school, $admin, 'sections'));
    }

    // ------------------------------------------------------- hide and show

    public function test_hiding_the_list_lasts_for_that_person_alone_until_they_bring_it_back(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $otherAdmin = $this->staffWith($school, School::ADMIN_ROLE);

        $this->actingAs($admin)
            ->post($school->url('getting-started/hide'))
            ->assertRedirect($school->url())
            ->assertSessionHas('status', 'Getting started is hidden. You can bring it back from the dashboard.');

        // Signed out and in again, so nothing carries over from the session.
        $this->post($school->url('logout'));
        $this->assertGuest();
        $this->post($school->url('login'), ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect($school->url());

        $list = $this->get($school->url())->inertiaProps('gettingStarted');
        $this->assertTrue($list['hidden']);
        $this->assertSame(5, $list['total']);

        $this->post($school->url('getting-started/show'))
            ->assertRedirect($school->url())
            ->assertSessionHas('status', 'Getting started is back.');

        $this->assertFalse($this->get($school->url())->inertiaProps('gettingStarted.hidden'));

        // Hiding it again leaves the other School Admin's list showing.
        $this->post($school->url('getting-started/hide'));
        $this->assertFalse($this->checklist($school, $otherAdmin)['hidden']);
    }

    public function test_guests_are_sent_to_sign_in_rather_than_hiding_anything(): void
    {
        [$school] = $this->admissionSchool();
        auth()->logout();

        $this->post($school->url('getting-started/hide'))->assertRedirect($school->url('login'));
        $this->post($school->url('getting-started/show'))->assertRedirect($school->url('login'));
    }

    public function test_staff_of_another_school_cannot_hide_its_list(): void
    {
        [$school] = $this->admissionSchool();
        $elsewhere = $this->openSchool('lnhs');
        $theirAdmin = $this->person($elsewhere, [School::ADMIN_ROLE]);

        $this->actingAs($theirAdmin)->post($school->url('getting-started/hide'))->assertForbidden();
        $this->actingAs($theirAdmin)->post($school->url('getting-started/show'))->assertForbidden();

        $this->assertNull($theirAdmin->fresh()->getting_started_hidden_at);
    }

    // --------------------------------------------- schools open before this

    /**
     * The migration works out who already saved from the rows their saves
     * left behind, so this one test writes those rows directly, as they
     * would stand on the day the migration runs.
     */
    public function test_schools_that_had_already_saved_are_not_asked_to_save_again(): void
    {
        $this->freezeSecond();

        $ownInstructions = School::factory()->active()->create(['subdomain' => 'instructions', 'payment_mode' => PaymentMode::Instructions]);
        $untouched = School::factory()->active()->create(['subdomain' => 'untouched', 'sections_skipped_at' => now()]);
        $addedAQuestion = School::factory()->active()->create(['subdomain' => 'added']);
        $tookAGroupAway = School::factory()->active()->create(['subdomain' => 'removed']);

        foreach ([$untouched, $addedAQuestion, $tookAGroupAway] as $school) {
            $this->within($school, fn () => app(ProvisionAdmissionForm::class)->provision($school));
        }

        $this->within($addedAQuestion, fn () => $addedAQuestion->admissionFormGroups()->first()->fields()->create([
            'school_id' => $addedAQuestion->id,
            'key' => 'custom_1',
            'label' => 'Favourite subject',
            'type' => AdmissionFieldType::Text,
            'position' => 99,
            'is_custom' => true,
        ]));

        $this->within($tookAGroupAway, fn () => $tookAGroupAway->admissionFormGroups()->create([
            'key' => 'custom_siblings',
            'label' => 'Siblings',
            'position' => 99,
            'is_custom' => true,
            'removed_at' => now(),
        ]));

        DB::table('schools')->where('id', $ownInstructions->id)->update(['updated_at' => '2026-09-01 08:00:00']);

        // As things stood before this change: none of the three columns.
        $migration = require database_path('migrations/2026_10_25_222804_add_getting_started_columns_to_schools_table.php');
        $migration->down();
        $migration->up();

        $saved = fn (School $school) => $school->fresh()->only(['payment_settings_saved_at', 'admission_form_saved_at', 'sections_skipped_at']);

        $this->assertEquals([
            'payment_settings_saved_at' => Carbon::parse('2026-09-01 08:00:00'),
            'admission_form_saved_at' => null,
            'sections_skipped_at' => null,
        ], $saved($ownInstructions));

        $this->assertEquals([
            'payment_settings_saved_at' => null,
            'admission_form_saved_at' => null,
            'sections_skipped_at' => null,
        ], $saved($untouched));

        foreach ([$addedAQuestion, $tookAGroupAway] as $school) {
            $this->assertEquals([
                'payment_settings_saved_at' => null,
                'admission_form_saved_at' => now(),
                'sections_skipped_at' => null,
            ], $saved($school));
        }
    }

    // --------------------------------------------------------------- cost

    public function test_the_list_costs_the_same_number_of_queries_however_much_is_set_up(): void
    {
        [$school, $admin] = $this->schoolThatSkippedSections();
        $year = $this->runningYear($school);
        $levels = $this->within($school, fn () => $school->gradeLevels()->inUse()->get());

        $cash = $this->plan($school, $year, 'Cash');
        $this->price($school, $year, $levels->first(), $cash);
        $this->section($school, $year, $levels->first()->id, 'Rizal');
        $little = $this->queriesFor($school, $admin);

        foreach (['Monthly' => 10, 'Quarterly' => 4] as $name => $count) {
            $plan = $this->plan($school, $year, $name, array_map(fn (int $n) => "Payment {$n}", range(1, $count)));

            foreach ($levels as $level) {
                $this->price($school, $year, $level, $plan);
                $this->price($school, $year, $level, $plan, item: 'Books');
            }
        }

        foreach ($levels as $level) {
            $this->section($school, $year, $level->id, 'Bonifacio', $admin);
        }

        $this->assertSame($little, $this->queriesFor($school, $admin));
    }
}
