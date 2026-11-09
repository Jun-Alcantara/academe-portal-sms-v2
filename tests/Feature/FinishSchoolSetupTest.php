<?php

namespace Tests\Feature;

use App\Enums\SchoolYearStatus;
use App\Enums\SetupStep;
use App\Models\SchoolYear;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The last step, and the only thing in the system that opens a school.
 */
class FinishSchoolSetupTest extends TestCase
{
    use RefreshDatabase, SetsUpSchools;

    public function test_the_summary_shows_everything_that_was_set_up(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);

        $this->actingAs($admin)
            ->get($school->url('setup/finish'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/Setup/Finish')
                ->has('summary.termSets', 2)
                ->has('summary.categories', 4)
                ->where('summary.schoolYear.name', '2026-2027')
                ->has('summary.schoolYear.terms', 6));
    }

    public function test_a_school_that_skipped_sections_says_so_rather_than_showing_nothing(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);

        $this->actingAs($admin)
            ->get($school->url('setup/finish'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->has('summary.sections', 0));
    }

    public function test_finishing_makes_the_school_and_its_first_year_active(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);

        $this->actingAs($admin)
            ->post($school->url('setup/finish'))
            ->assertRedirect($school->url());

        $this->assertFalse($school->fresh()->status->isPendingSetup());
        $this->assertSame(
            SchoolYearStatus::Active,
            $this->within($school, fn () => $school->schoolYears()->sole()->status),
        );
    }

    public function test_the_dashboard_opens_afterwards_and_the_wizard_is_gone(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);
        $this->actingAs($admin)->post($school->url('setup/finish'));

        $this->actingAs($admin)
            ->get($school->url())
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('School/Dashboard'));

        // Every way back into the wizard now leads out of it again.
        $this->actingAs($admin)->get($school->url('setup'))->assertRedirect($school->url());
        $this->actingAs($admin)->get($school->url('setup/terms'))->assertRedirect($school->url());
        $this->actingAs($admin)->post($school->url('setup/terms'), [])->assertRedirect($school->url());
    }

    public function test_the_side_menu_is_left_out_during_setup_and_appears_once_it_is_finished(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);

        $this->actingAs($admin)
            ->get($school->url('setup/finish'))
            ->assertInertia(fn ($page) => $page->where('school.menu', null));

        $this->actingAs($admin)->post($school->url('setup/finish'));

        $this->actingAs($admin)
            ->get($school->url())
            ->assertInertia(fn ($page) => $page
                ->where('school.menu', [
                    ['key' => 'dashboard', 'href' => $school->url()],
                    ['key' => 'school_years', 'href' => $school->url('school-years')],
                    ['key' => 'grade_levels', 'href' => $school->url('grade-levels')],
                    ['key' => 'sections', 'href' => $school->url('sections')],
                    ['key' => 'fees.items', 'href' => $school->url('fees/items')],
                    ['key' => 'fees.plans', 'href' => $school->url('fees/plans')],
                    ['key' => 'fees.schedule', 'href' => $school->url('fees/schedule')],
                    ['key' => 'fees.discounts', 'href' => $school->url('fees/discounts')],
                    ['key' => 'applicants', 'href' => $school->url('applicants')],
                    ['key' => 'admission.settings', 'href' => $school->url('admission')],
                    ['key' => 'students', 'href' => $school->url('students')],
                    ['key' => 'payments.collect', 'href' => $school->url('payments/collect')],
                    ['key' => 'payments.charges', 'href' => $school->url('payments/charges')],
                    ['key' => 'payments.bulk_charges', 'href' => $school->url('payments/bulk-charges')],
                    ['key' => 'payments', 'href' => $school->url('payments')],
                    ['key' => 'staff', 'href' => $school->url('staff')],
                    ['key' => 'roles', 'href' => $school->url('roles')],
                    ['key' => 'settings.payment', 'href' => $school->url('settings/payment')],
                    ['key' => 'settings.payment_categories', 'href' => $school->url('settings/payment-categories')],
                ]));
    }

    public function test_signing_back_in_afterwards_goes_to_the_dashboard(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);
        $this->actingAs($admin)->post($school->url('setup/finish'));

        $this->actingAs($admin)->post($school->url('logout'));

        $this->actingAs($admin)
            ->get($school->url())
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('School/Dashboard'));
    }

    public function test_finishing_cannot_be_reached_before_the_steps_before_it(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::GradeLevels);

        $this->actingAs($admin)
            ->post($school->url('setup/finish'))
            ->assertRedirect($school->url('setup'));

        $this->assertTrue($school->fresh()->status->isPendingSetup());
    }

    public function test_a_school_cannot_hold_two_active_school_years(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);
        $this->actingAs($admin)->post($school->url('setup/finish'));

        $this->expectException(QueryException::class);

        // Not guarded by everything that writes remembering to check. The
        // database itself will not hold a second one.
        $this->within($school, fn () => SchoolYear::factory()->active()->create([
            'school_id' => $school->id,
        ]));
    }

    public function test_the_summary_links_back_to_each_step_and_carries_dates_to_draw(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);

        $this->actingAs($admin)
            ->get($school->url('setup/finish'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('editUrls.termSets', $school->url('setup/terms'))
                ->where('editUrls.gradeLevels', $school->url('setup/grade-levels'))
                ->where('editUrls.schoolYear', $school->url('setup/school-year'))
                ->where('editUrls.sections', $school->url('setup/sections'))
                ->has('summary.schoolYear.startsOnDate')
                ->has('summary.schoolYear.terms.0.termSet')
                ->has('summary.schoolYear.terms.0.startsOnDate'));
    }

    public function test_opening_the_school_says_so_in_a_short_note(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);

        $this->actingAs($admin)
            ->post($school->url('setup/finish'))
            ->assertSessionHas('status', "{$school->name} is now open. Welcome.");
    }
}
