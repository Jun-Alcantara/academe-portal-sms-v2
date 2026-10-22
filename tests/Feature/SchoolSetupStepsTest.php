<?php

namespace Tests\Feature;

use App\Enums\SetupStep;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * What each step of setup accepts, and what it refuses.
 *
 * Every refusal here is posted directly rather than driven through a form, so
 * what is proven is the server's rule and not the browser's.
 */
class SchoolSetupStepsTest extends TestCase
{
    use RefreshDatabase, SetsUpSchools;

    // Step one: school details

    public function test_the_first_step_shows_the_name_logo_and_code(): void
    {
        $school = $this->school(['prefix' => 'MP']);

        $this->actingAs($this->admin($school))
            ->get($school->url('setup/school'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('details.name', $school->name)
                ->where('details.prefix', 'MP')
                ->has('details.logoUrl')
                // The web address is not offered here at all. It is how every
                // request finds its school and is already in links that have
                // gone out, so there is nothing to show and nothing to change.
                ->missing('details.host'));
    }

    public function test_the_name_can_be_changed(): void
    {
        $school = $this->school(['prefix' => 'MP']);

        $this->actingAs($this->admin($school))->post($school->url('setup/school'), [
            'name' => 'Mahabang Parang Elementary School',
            'prefix' => 'MP',
        ])->assertRedirect($school->url('setup/starting-point'));

        $this->assertSame('Mahabang Parang Elementary School', $school->fresh()->name);
    }

    public function test_the_school_code_can_be_corrected_during_setup(): void
    {
        $school = $this->school(['prefix' => 'MP']);

        $this->actingAs($this->admin($school))->post($school->url('setup/school'), [
            'name' => $school->name,
            'prefix' => 'MPES',
        ])->assertRedirect();

        $this->assertSame('MPES', $school->fresh()->prefix);
    }

    public function test_the_school_code_can_no_longer_be_changed_once_the_school_is_open(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Finish);
        $this->actingAs($admin)->post($school->url('setup/finish'));

        $before = $school->fresh()->prefix;

        // Setup is the only screen that offers it, and setup is gone.
        $this->actingAs($admin)
            ->post($school->url('setup/school'), ['name' => $school->name, 'prefix' => 'XX'])
            ->assertRedirect($school->url());

        $this->assertSame($before, $school->fresh()->prefix);
    }

    public function test_a_school_code_that_is_not_letters_and_numbers_is_refused(): void
    {
        $school = $this->school(['prefix' => 'MP']);

        $this->actingAs($this->admin($school))
            ->post($school->url('setup/school'), ['name' => $school->name, 'prefix' => 'M P-1'])
            ->assertSessionHasErrors('prefix');

        $this->assertSame('MP', $school->fresh()->prefix);
    }

    public function test_two_schools_may_still_share_a_school_code(): void
    {
        $this->school(['subdomain' => 'other', 'prefix' => 'MP']);
        $mine = $this->school(['prefix' => 'XX']);

        $this->actingAs($this->admin($mine))
            ->post($mine->url('setup/school'), ['name' => $mine->name, 'prefix' => 'MP'])
            ->assertSessionHasNoErrors();

        $this->assertSame('MP', $mine->fresh()->prefix);
    }

    public function test_the_logo_can_be_replaced(): void
    {
        Storage::fake('public');
        $school = $this->school(['logo_path' => 'school-logos/old.png']);
        Storage::disk('public')->put('school-logos/old.png', 'x');

        $this->actingAs($this->admin($school))->post($school->url('setup/school'), [
            'name' => $school->name,
            'prefix' => $school->prefix,
            'logo' => UploadedFile::fake()->image('new.png'),
        ])->assertRedirect();

        $this->assertNotSame('school-logos/old.png', $school->fresh()->logo_path);
        Storage::disk('public')->assertExists($school->fresh()->logo_path);
        Storage::disk('public')->assertMissing('school-logos/old.png');
    }

    public function test_the_web_address_cannot_be_changed_even_by_posting_it(): void
    {
        $school = $this->school(['prefix' => 'MP']);

        $this->actingAs($this->admin($school))->post($school->url('setup/school'), [
            'name' => $school->name,
            'prefix' => 'MP',
            'subdomain' => 'somewhere-else',
        ])->assertRedirect();

        $this->assertSame('mpnhs', $school->fresh()->subdomain);
    }

    public function test_the_name_is_required(): void
    {
        $school = $this->school();

        $this->actingAs($this->admin($school))
            ->post($school->url('setup/school'), ['name' => '', 'prefix' => 'MP'])
            ->assertSessionHasErrors('name');
    }

    // Step three: term sets

    public function test_terms_can_be_renamed_reordered_and_removed(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::TermSets);

        $this->actingAs($admin)->post($school->url('setup/terms'), [
            'term_sets' => [[
                'id' => null,
                'name' => 'Trimesters',
                'terms' => [
                    ['id' => null, 'name' => 'Third'],
                    ['id' => null, 'name' => 'First'],
                ],
            ]],
        ])->assertRedirect($school->url('setup/grade-levels'));

        $termSets = $this->within($school, fn () => $school->termSets()->with('terms')->get());

        $this->assertCount(1, $termSets);
        $this->assertSame('Trimesters', $termSets[0]->name);
        // The order rows arrive in is the order they are kept in.
        $this->assertSame(['Third', 'First'], $termSets[0]->terms->pluck('name')->all());
    }

    public function test_moving_on_with_no_terms_at_all_is_refused(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::TermSets);

        $this->actingAs($admin)
            ->post($school->url('setup/terms'), ['term_sets' => []])
            ->assertSessionHasErrors('term_sets');
    }

    public function test_a_set_of_terms_with_nothing_in_it_is_refused(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::TermSets);

        $this->actingAs($admin)->post($school->url('setup/terms'), [
            'term_sets' => [['id' => null, 'name' => 'Quarters', 'terms' => []]],
        ])->assertSessionHasErrors('term_sets.0.terms');
    }

    // Step four: grade levels

    public function test_a_group_without_a_set_of_terms_is_refused(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::GradeLevels);

        $this->actingAs($admin)->post($school->url('setup/grade-levels'), [
            'categories' => [[
                'id' => null,
                'name' => 'Elementary',
                'term_set_id' => null,
                'grade_levels' => [['id' => null, 'name' => 'Grade 1']],
            ]],
        ])->assertSessionHasErrors('categories.0.term_set_id');
    }

    public function test_a_group_with_no_grade_levels_is_refused(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::GradeLevels);
        $termSetId = $this->within($school, fn () => $school->termSets()->value('id'));

        $this->actingAs($admin)->post($school->url('setup/grade-levels'), [
            'categories' => [[
                'id' => null,
                'name' => 'Elementary',
                'term_set_id' => $termSetId,
                'grade_levels' => [],
            ]],
        ])->assertSessionHasErrors('categories.0.grade_levels');
    }

    public function test_moving_on_with_no_grade_levels_at_all_is_refused(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::GradeLevels);

        $this->actingAs($admin)
            ->post($school->url('setup/grade-levels'), ['categories' => []])
            ->assertSessionHasErrors('categories');
    }

    public function test_coming_back_to_grade_levels_says_how_many_sections_each_has(): void
    {
        // Setup still really deletes a grade level, so the step needs these
        // counts to warn before a save takes sections with it.
        [$school, $admin] = $this->schoolAt(SetupStep::Sections);
        $grade7 = $this->within($school, fn () => $school->gradeLevels()->where('name', 'Grade 7')->value('id'));

        $this->actingAs($admin)->post($school->url('setup/sections'), [
            'sections' => [
                ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Rizal'],
                ['id' => null, 'grade_level_id' => $grade7, 'name' => 'Bonifacio'],
            ],
        ]);

        $this->actingAs($admin)
            ->get($school->url('setup/grade-levels'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('categories', function ($categories) use ($grade7) {
                $levels = collect($categories)->flatMap(fn ($category) => $category['grade_levels']);

                return $levels->firstWhere('id', $grade7)['sections_count'] === 2
                    && $levels->where('id', '!=', $grade7)->every(fn ($level) => $level['sections_count'] === 0);
            }));
    }

    // Step five: the school year

    public function test_dates_are_asked_for_once_per_term_of_every_set_in_use(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::SchoolYear);

        $this->actingAs($admin)
            ->get($school->url('setup/school-year'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/Setup/SchoolYear')
                // Quarters and Semesters, both in use by the ready-made setup.
                ->has('termSets', 2)
                ->has('termSets.0.terms', 4));
    }

    public function test_a_school_year_that_ends_before_it_starts_is_refused(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::SchoolYear);

        $this->actingAs($admin)->post(
            $school->url('setup/school-year'),
            $this->schoolYearPayload($school, ['starts_on' => '2027-06-01', 'ends_on' => '2026-06-01']),
        )->assertSessionHasErrors('ends_on');
    }

    public function test_a_term_outside_the_school_year_is_refused(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::SchoolYear);

        $payload = $this->schoolYearPayload($school);
        $payload['terms'][0]['starts_on'] = '2025-01-01';

        $this->actingAs($admin)
            ->post($school->url('setup/school-year'), $payload)
            ->assertSessionHasErrors('terms.0.starts_on');
    }

    public function test_a_missing_term_date_is_refused_naming_the_term(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::SchoolYear);

        $payload = $this->schoolYearPayload($school);
        $payload['terms'][2]['ends_on'] = '';

        $this->actingAs($admin)
            ->post($school->url('setup/school-year'), $payload)
            ->assertSessionHasErrors('terms.2.ends_on');
    }

    public function test_leaving_a_term_out_altogether_is_refused(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::SchoolYear);

        $payload = $this->schoolYearPayload($school);
        array_pop($payload['terms']);

        $this->actingAs($admin)
            ->post($school->url('setup/school-year'), $payload)
            ->assertSessionHasErrors('terms');
    }

    public function test_the_school_year_is_saved_with_its_term_dates(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::SchoolYear);

        $this->actingAs($admin)
            ->post($school->url('setup/school-year'), $this->schoolYearPayload($school))
            ->assertRedirect($school->url('setup/sections'));

        $year = $this->within($school, fn () => $school->schoolYears()->with('terms')->sole());

        $this->assertSame('2026-2027', $year->name);
        $this->assertCount(6, $year->terms);
    }

    public function test_coming_back_to_the_school_year_updates_it_rather_than_adding_another(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::Sections);

        $this->actingAs($admin)->post(
            $school->url('setup/school-year'),
            $this->schoolYearPayload($school, ['name' => '2027-2028']),
        );

        $years = $this->within($school, fn () => $school->schoolYears()->get());

        $this->assertCount(1, $years);
        $this->assertSame('2027-2028', $years[0]->name);
    }
}
