<?php

namespace Tests\Feature;

use App\Admission\SwitchAdmission;
use App\Enums\SchoolYearStatus;
use App\Models\FeeSchedulePrice;
use App\Models\SchoolYear;
use App\SchoolYears\CloseSchoolYear;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsUpAdmission;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The Admission screen: which school years take applications, and the
 * school's settings for its form.
 */
class AdmissionSettingsTest extends TestCase
{
    use RefreshDatabase, SetsUpAdmission, SetsUpSchools;

    public function test_every_year_that_is_not_closed_is_listed_with_admission_off(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $this->upcomingYear($school);

        $this->actingAs($admin)
            ->get($school->url('admission'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/Admission/Index')
                ->has('years', 2)
                ->where('years.0.name', '2026-2027')
                ->where('years.0.open', false)
                ->where('years.1.name', '2027-2028')
                ->where('years.1.open', false));
    }

    public function test_opening_is_refused_and_says_exactly_what_is_missing(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $cash = $this->plan($school, $year, 'Cash');
        $this->plan($school, $year, 'Quarterly', ['Q1', 'Q2'], dated: false);
        $this->price($school, $year, $this->level($school, 'Grade 7'), $cash);

        $this->actingAs($admin)
            ->post($school->url("admission/years/{$year->id}"), ['open' => true])
            ->assertSessionHasErrors(SwitchAdmission::ERROR);

        $this->assertFalse($year->fresh()->admission_open);

        $missing = collect($this->actingAs($admin)->get($school->url('admission'))->inertiaProps('years.0.missing'));

        $this->assertContains('Grade 3 has no prices yet.', $missing->pluck('message'));
        $this->assertContains('Quarterly: Q1 and Q2 have no due dates.', $missing->pluck('message'));
        $this->assertNotContains('Grade 7 has no prices yet.', $missing->pluck('message'));
        $this->assertSame(
            $school->url("fees/schedule?year={$year->id}"),
            $missing->firstWhere('message', 'Grade 3 has no prices yet.')['url'],
        );
    }

    public function test_a_complete_year_opens_and_can_always_be_closed_again(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $this->completeYear($school, $year);

        $this->actingAs($admin)
            ->post($school->url("admission/years/{$year->id}"), ['open' => true])
            ->assertSessionHasNoErrors();

        $this->assertTrue($year->fresh()->admission_open);

        $this->actingAs($admin)
            ->post($school->url("admission/years/{$year->id}"), ['open' => false])
            ->assertSessionHasNoErrors();

        $this->assertFalse($year->fresh()->admission_open);
    }

    public function test_closing_a_school_year_closes_its_admission_and_it_cannot_be_opened(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $this->completeYear($school, $year);
        $this->openAdmission($school, $year);
        $this->upcomingYear($school);

        $this->within($school, fn () => app(CloseSchoolYear::class)->close($school, $year));

        $this->assertSame(SchoolYearStatus::Closed, $year->fresh()->status);
        $this->assertFalse($year->fresh()->admission_open);

        $this->actingAs($admin)
            ->post($school->url("admission/years/{$year->id}"), ['open' => true])
            ->assertSessionHasErrors(SwitchAdmission::ERROR);

        $this->assertFalse($year->fresh()->admission_open);
    }

    public function test_an_open_year_warns_about_what_has_become_incomplete(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $this->completeYear($school, $year);
        $this->openAdmission($school, $year);

        $this->plan($school, $year, 'Monthly', ['June', 'July'], dated: false);

        $this->actingAs($admin)
            ->get($school->url('admission'))
            ->assertInertia(fn ($page) => $page
                ->where('years.0.open', true)
                ->where('years.0.missing.0.message', 'Monthly: June and July have no due dates.'));
    }

    public function test_a_grade_level_left_off_the_form_is_always_named_in_the_warnings(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $this->completeYear($school, $year);
        $this->openAdmission($school, $year);

        // Grade 3's only extra price is on a hidden plan; Grade 4's is on a plan with no due dates.
        $this->within($school, fn () => FeeSchedulePrice::query()
            ->whereHas('scheduleItem.schedule', fn ($query) => $query->whereIn('grade_level_id', [
                $this->level($school, 'Grade 3')->id,
                $this->level($school, 'Grade 4')->id,
            ]))
            ->delete());
        $hidden = $this->plan($school, $year, 'Old plan');
        $this->price($school, $year, $this->level($school, 'Grade 3'), $hidden);
        $this->within($school, fn () => $hidden->update(['hidden_at' => now()]));
        $undated = $this->plan($school, $year, 'Monthly', ['June'], dated: false);
        $this->price($school, $year, $this->level($school, 'Grade 4'), $undated);

        $missing = collect($this->actingAs($admin)->get($school->url('admission'))->inertiaProps('years.0.missing'))->pluck('message');

        $this->assertContains('Grade 3 has no prices yet.', $missing);
        $this->assertContains('Grade 4 is not offered until one of its payment plans is complete.', $missing);
        $this->assertContains('Monthly: June has no due date.', $missing);

        $offered = collect($this->get($school->url('online-admission'))->inertiaProps('years.0.levels'))
            ->flatMap(fn ($level) => $level['gradeLevels'])->pluck('name');
        $this->assertNotContains('Grade 3', $offered);
        $this->assertNotContains('Grade 4', $offered);
    }

    public function test_the_settings_are_saved(): void
    {
        [$school, $admin] = $this->admissionSchool();

        $this->actingAs($admin)
            ->post($school->url('admission'), [
                'privacy_text' => '  We keep your details safe.  ',
                'parents_pick_plan' => false,
            ])
            ->assertSessionHasNoErrors();

        $school->refresh();
        $this->assertSame('We keep your details safe.', $school->admission_privacy_text);
        $this->assertFalse($school->admission_parents_pick_plan);

        $this->actingAs($admin)
            ->post($school->url('admission'), ['privacy_text' => '', 'parents_pick_plan' => true]);

        $this->assertNull($school->fresh()->admission_privacy_text);
        $this->assertTrue($school->fresh()->admission_parents_pick_plan);
    }

    public function test_staff_without_the_permission_cannot_see_or_use_the_screen(): void
    {
        [$school] = $this->admissionSchool();
        $year = $this->runningYear($school);
        $this->completeYear($school, $year);
        $registrar = $this->staffWith($school, 'Registrar');

        // A page visit is turned back to the dashboard; anything sent is refused outright.
        $this->actingAs($registrar)->get($school->url('admission'))->assertRedirect($school->url());
        $this->actingAs($registrar)->post($school->url('admission'), ['parents_pick_plan' => false])->assertForbidden();
        $this->actingAs($registrar)->post($school->url("admission/years/{$year->id}"), ['open' => true])->assertForbidden();

        $this->assertFalse($year->fresh()->admission_open);
        $this->assertTrue($school->fresh()->admission_parents_pick_plan);

        $menu = collect($this->actingAs($registrar)->get($school->url())->inertiaProps('school.menu'))->pluck('key');
        $this->assertNotContains('admission.settings', $menu);
    }

    public function test_another_schools_year_cannot_be_switched(): void
    {
        [$school, $admin] = $this->admissionSchool();
        $other = $this->school(['subdomain' => 'other']);
        $theirs = $this->within($other, fn () => SchoolYear::factory()->create(['school_id' => $other->id]));

        $this->actingAs($admin)->post($school->url("admission/years/{$theirs->id}"), ['open' => true])->assertNotFound();
    }
}
