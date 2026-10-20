<?php

namespace Tests\Feature;

use App\Enums\SchoolYearStatus;
use App\Enums\SetupStep;
use App\Models\School;
use App\Models\SchoolYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * School years after setup has finished.
 *
 * The wizard creates the first one and nothing else ever could, so without
 * this screen a school could never start its second year.
 *
 * The rule these tests exist to hold is that a school always has exactly one
 * running school year: only one can be planned ahead, closing hands over to
 * it automatically, and closing is refused when there is nothing waiting.
 */
class SchoolYearManagementTest extends TestCase
{
    use RefreshDatabase, SetsUpSchools;

    /**
     * A school that has finished setup, with its first year running.
     *
     * @return array{0: School, 1: User}
     */
    private function openSchool(): array
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);

        $this->actingAs($admin)->post($school->url('setup/finish'));

        return [$school->fresh(), $admin];
    }

    /**
     * Next year, with every term it has to answer for dated inside it.
     *
     * @return array<string, mixed>
     */
    private function nextYear(School $school, array $overrides = []): array
    {
        return $this->within($school, fn () => $overrides + [
            'name' => '2027-2028',
            'starts_on' => '2027-06-01',
            'ends_on' => '2028-03-31',
            'terms' => $school->termsInUse()->map(fn ($term) => [
                'term_id' => $term->id,
                'starts_on' => '2027-06-01',
                'ends_on' => '2027-08-31',
            ])->all(),
        ]);
    }

    private function yearNamed(School $school, string $name): SchoolYear
    {
        return $this->within($school, fn () => $school->schoolYears()->where('name', $name)->sole());
    }

    public function test_the_screen_lists_every_school_year_the_school_has(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)->get($school->url('school-years'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/SchoolYears/Index')
                ->has('schoolYears', 1)
                ->where('schoolYears.0.name', '2026-2027')
                ->where('schoolYears.0.status', 'active')
                ->where('canAddSchoolYear', true));
    }

    public function test_a_school_year_can_be_added_and_waits_to_start(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)
            ->post($school->url('school-years'), $this->nextYear($school))
            ->assertSessionHasNoErrors();

        $this->assertSame(SchoolYearStatus::Upcoming, $this->yearNamed($school, '2027-2028')->status);

        // The year that was running is still the one running.
        $this->assertSame('2026-2027', $this->within(
            $school,
            fn () => $school->schoolYears()->active()->sole()->name,
        ));
    }

    public function test_only_one_school_year_can_be_planned_ahead(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)->post($school->url('school-years'), $this->nextYear($school));

        $this->actingAs($admin)
            ->post($school->url('school-years'), $this->nextYear($school, ['name' => '2028-2029']))
            ->assertSessionHasErrors('name');

        $this->assertSame(2, $this->within($school, fn () => $school->schoolYears()->count()));
    }

    public function test_the_running_school_year_can_be_corrected(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->yearNamed($school, '2026-2027');

        $this->actingAs($admin)
            ->post($school->url("school-years/{$running->id}"), $this->within(
                $school,
                fn () => $this->schoolYearPayload($school, ['name' => '2026-2027 (revised)']),
            ))
            ->assertSessionHasNoErrors();

        $this->assertSame('2026-2027 (revised)', $running->fresh()->name);
    }

    public function test_a_closed_school_year_cannot_be_changed(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->actingAs($admin)->post($school->url('school-years'), $this->nextYear($school));

        $closing = $this->yearNamed($school, '2026-2027');
        $this->actingAs($admin)->post($school->url("school-years/{$closing->id}/close"));

        $this->actingAs($admin)
            ->post($school->url("school-years/{$closing->id}"), $this->within(
                $school,
                fn () => $this->schoolYearPayload($school, ['name' => 'Changed after closing']),
            ))
            ->assertForbidden();

        $this->assertSame('2026-2027', $closing->fresh()->name);
    }

    public function test_closing_is_refused_while_no_school_year_is_waiting(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->yearNamed($school, '2026-2027');

        $this->actingAs($admin)
            ->post($school->url("school-years/{$running->id}/close"))
            ->assertSessionHasErrors('close');

        $this->assertSame(SchoolYearStatus::Active, $running->fresh()->status);
    }

    public function test_closing_hands_the_school_over_to_the_waiting_year(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->actingAs($admin)->post($school->url('school-years'), $this->nextYear($school));

        $closing = $this->yearNamed($school, '2026-2027');

        $this->actingAs($admin)
            ->post($school->url("school-years/{$closing->id}/close"))
            ->assertSessionHasNoErrors();

        $this->assertSame(SchoolYearStatus::Closed, $closing->fresh()->status);
        $this->assertSame(SchoolYearStatus::Active, $this->yearNamed($school, '2027-2028')->status);
    }

    public function test_a_school_never_has_more_than_one_running_year(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->actingAs($admin)->post($school->url('school-years'), $this->nextYear($school));
        $closing = $this->yearNamed($school, '2026-2027');

        $this->actingAs($admin)->post($school->url("school-years/{$closing->id}/close"));

        $this->assertSame(1, $this->within(
            $school,
            fn () => $school->schoolYears()->active()->count(),
        ));
    }

    public function test_an_upcoming_school_year_can_be_removed(): void
    {
        [$school, $admin] = $this->openSchool();
        $this->actingAs($admin)->post($school->url('school-years'), $this->nextYear($school));
        $upcoming = $this->yearNamed($school, '2027-2028');

        $this->actingAs($admin)
            ->post($school->url("school-years/{$upcoming->id}/remove"))
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $this->within($school, fn () => $school->schoolYears()->count()));
    }

    public function test_the_running_school_year_cannot_be_removed(): void
    {
        [$school, $admin] = $this->openSchool();
        $running = $this->yearNamed($school, '2026-2027');

        $this->actingAs($admin)
            ->post($school->url("school-years/{$running->id}/remove"))
            ->assertForbidden();

        $this->assertSame(1, $this->within($school, fn () => $school->schoolYears()->count()));
    }

    public function test_a_term_cannot_be_dated_outside_its_school_year(): void
    {
        [$school, $admin] = $this->openSchool();

        $payload = $this->nextYear($school);
        $payload['terms'][0]['starts_on'] = '2027-05-01';

        $this->actingAs($admin)
            ->post($school->url('school-years'), $payload)
            ->assertSessionHasErrors('terms.0.starts_on');

        $this->assertSame(1, $this->within($school, fn () => $school->schoolYears()->count()));
    }

    public function test_staff_without_the_permission_are_refused(): void
    {
        [$school] = $this->openSchool();
        $teacher = $this->staffWith($school, 'Teacher');

        /*
         * Sent to the dashboard with a note rather than shown a bare error
         * page, which is what this codebase does with a page someone's roles
         * do not allow — see the exception handler in bootstrap/app.php. A
         * write is refused outright.
         */
        $this->actingAs($teacher)->get($school->url('school-years'))->assertRedirect($school->url());

        $this->actingAs($teacher)
            ->post($school->url('school-years'), $this->nextYear($school))
            ->assertForbidden();
    }

    public function test_a_school_year_belonging_to_another_school_cannot_be_reached(): void
    {
        [$mine, $admin] = $this->openSchool();

        $theirs = $this->school(['subdomain' => 'other']);
        $theirYear = $this->within($theirs, fn () => SchoolYear::create([
            'school_id' => $theirs->id,
            'name' => 'Not yours',
            'starts_on' => '2026-06-01',
            'ends_on' => '2027-03-31',
            'status' => SchoolYearStatus::Upcoming,
        ]));

        $this->actingAs($admin)
            ->post($mine->url("school-years/{$theirYear->id}/remove"))
            ->assertNotFound();

        $this->assertNotNull($this->within($theirs, fn () => SchoolYear::find($theirYear->id)));
    }
}
