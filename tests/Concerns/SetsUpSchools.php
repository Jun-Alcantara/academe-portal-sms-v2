<?php

namespace Tests\Concerns;

use App\Enums\SetupStep;
use App\Models\School;
use App\Models\SetupTemplate;
use App\Models\User;
use App\Setup\SyncSections;
use App\Staff\SchoolRoles;
use App\Tenancy\CurrentSchool;
use Database\Seeders\SetupTemplateSeeder;

/**
 * Building a school partway through setup, so a test about step five does not
 * have to walk through steps one to four to get there.
 *
 * Everything here goes through the same writing the screens do, rather than
 * inserting rows directly, so a test that passes is evidence the screens work
 * and not merely that the tables accept data.
 */
trait SetsUpSchools
{
    /**
     * A school with the roles every school is created with.
     */
    private function school(array $attributes = []): School
    {
        $school = School::factory()->create($attributes + ['subdomain' => 'mpnhs']);

        app(SchoolRoles::class)->provision($school);

        return $school;
    }

    /**
     * Someone holding the School Admin role in the school.
     */
    private function admin(School $school): User
    {
        return $this->staffWith($school, School::ADMIN_ROLE);
    }

    /**
     * A signed-up staff member of the school holding the roles named.
     */
    private function staffWith(School $school, string ...$roles): User
    {
        $user = User::factory()->create(['school_id' => $school->id]);

        $this->asTeam($school, fn () => $user->assignRole($roles));

        return $user;
    }

    /**
     * Run something with Spatie's team set to the school, the way every
     * request on the school's address does.
     */
    private function asTeam(School $school, callable $callback): mixed
    {
        setPermissionsTeamId($school->id);

        return $callback();
    }

    /**
     * Read a school's own records.
     *
     * School-owned models are filtered to whichever school the last request
     * resolved, so after driving two schools in one test, reading the first
     * one's rows without saying so gets the second one's answer, or none.
     * Tests that touch two schools go through here.
     */
    private function within(School $school, callable $callback): mixed
    {
        app(CurrentSchool::class)->set($school);

        return $callback();
    }

    private function template(): SetupTemplate
    {
        $this->seed(SetupTemplateSeeder::class);

        return SetupTemplate::firstOrFail();
    }

    /**
     * A school admin who has worked through to the step named, having taken
     * the ready-made setup on the way.
     *
     * @return array{0: School, 1: User}
     */
    private function schoolAt(SetupStep $step): array
    {
        $school = $this->school();
        $admin = $this->admin($school);

        if (! $step->isAfter(SetupStep::SchoolDetails)) {
            return [$school, $admin];
        }

        $this->actingAs($admin)->post($school->url('setup/school'), [
            'name' => $school->name,
            'prefix' => $school->prefix,
        ]);

        if ($step->isAfter(SetupStep::Template)) {
            $this->actingAs($admin)->post($school->url('setup/starting-point'), [
                'starting_point' => (string) $this->template()->id,
            ]);
        }

        if ($step->isAfter(SetupStep::TermSets)) {
            $this->actingAs($admin)->post($school->url('setup/terms'), [
                'term_sets' => $this->termSetsPayload($school),
            ]);
        }

        if ($step->isAfter(SetupStep::GradeLevels)) {
            $this->actingAs($admin)->post($school->url('setup/grade-levels'), [
                'categories' => $this->categoriesPayload($school),
            ]);
        }

        if ($step->isAfter(SetupStep::SchoolYear)) {
            $this->actingAs($admin)->post($school->url('setup/school-year'), $this->schoolYearPayload($school));
        }

        if ($step->isAfter(SetupStep::Sections)) {
            $this->actingAs($admin)->post($school->url('setup/sections'), ['sections' => []]);
        }

        return [$school->fresh(), $admin];
    }

    /** The school's term sets, in the shape the screen sends them back. */
    private function termSetsPayload(School $school): array
    {
        app(CurrentSchool::class)->set($school);

        return $school->termSets()->with('terms')->get()
            ->map(fn ($termSet) => [
                'id' => $termSet->id,
                'name' => $termSet->name,
                'terms' => $termSet->terms
                    ->map(fn ($term) => ['id' => $term->id, 'name' => $term->name])
                    ->all(),
            ])->all();
    }

    /** The school's grade level groups, in the shape the screen sends back. */
    private function categoriesPayload(School $school): array
    {
        app(CurrentSchool::class)->set($school);

        return $school->levelCategories()->with('gradeLevels')->get()
            ->map(fn ($category) => [
                'id' => $category->id,
                'name' => $category->name,
                'term_set_id' => $category->term_set_id,
                'grade_levels' => $category->gradeLevels
                    ->map(fn ($level) => ['id' => $level->id, 'name' => $level->name])
                    ->all(),
            ])->all();
    }

    /**
     * A year's sections as the Sections screen posts them, drawn with the
     * grade levels in use now and the year's sections as they are now.
     *
     * @param  list<array<string, mixed>>  $sections
     * @return array{grade_level_ids: list<int>, sections_version: string, sections: list<array<string, mixed>>}
     */
    private function sectionsPayload(School $school, int $schoolYearId, array $sections): array
    {
        return $this->within($school, fn () => [
            'grade_level_ids' => $school->gradeLevels()->inUse()->pluck('grade_levels.id')->all(),
            // A year of another school has no version here; such a post is meant to find nothing.
            'sections_version' => ($year = $school->schoolYears()->find($schoolYearId)) === null
                ? 'not-this-school'
                : app(SyncSections::class)->version($year),
            'sections' => $sections,
        ]);
    }

    /** A school year covering every term the school actually uses. */
    private function schoolYearPayload(School $school, array $overrides = []): array
    {
        app(CurrentSchool::class)->set($school);

        return $overrides + [
            'name' => '2026-2027',
            'starts_on' => '2026-06-01',
            'ends_on' => '2027-03-31',
            'terms' => $school->termsInUse()->map(fn ($term) => [
                'term_id' => $term->id,
                'starts_on' => '2026-06-01',
                'ends_on' => '2026-08-31',
            ])->all(),
        ];
    }
}
