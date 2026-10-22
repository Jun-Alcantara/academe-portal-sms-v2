<?php

namespace Tests\Feature;

use App\Enums\SetupStep;
use App\GradeLevels\SaveGradeLevels;
use App\Models\FeeSchedule;
use App\Models\GradeLevel;
use App\Models\LevelCategory;
use App\Models\School;
use App\Models\Section;
use App\Models\TermSet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\SetsUpSchools;
use Tests\TestCase;

/**
 * The Grade levels screen, after setup.
 *
 * The rule most of these hold is that a save can rename, reorder and add, but
 * never remove or archive anything, whatever it is sent. A picture that does
 * not name exactly what is in use is refused whole.
 *
 * The school set up here takes the ready-made setup: Kindergarten (Kinder),
 * Elementary (Grades 1 to 6) and Junior High (Grades 7 to 10) on Quarters,
 * then Senior High (Grades 11 and 12) on Semesters.
 */
class GradeLevelManagementTest extends TestCase
{
    use RefreshDatabase, SetsUpSchools;

    /**
     * A school that has finished setup, with 2026-2027 running.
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
     * The screen's picture, in the shape it posts back.
     *
     * @return list<array{id: int|null, name: string, term_set_id: int|null, grade_levels: list<array{id: int|null, name: string}>}>
     */
    private function picture(School $school, User $user): array
    {
        $categories = $this->actingAs($user)->get($school->url('grade-levels'))->inertiaProps('categories');

        return array_map(fn (array $group) => [
            'id' => $group['id'],
            'name' => $group['name'],
            'term_set_id' => $group['term_set_id'],
            'grade_levels' => array_map(
                fn (array $level) => ['id' => $level['id'], 'name' => $level['name']],
                $group['grade_levels'],
            ),
        ], $categories);
    }

    private function save(School $school, User $user, array $picture): TestResponse
    {
        return $this->actingAs($user)->post($school->url('grade-levels'), ['categories' => $picture]);
    }

    /** Where the group of that name sits in a picture. */
    private function at(array $picture, string $group): int
    {
        return array_search($group, array_column($picture, 'name'), true);
    }

    private function level(School $school, string $name): GradeLevel
    {
        return $this->within($school, fn () => $school->gradeLevels()->where('name', $name)->sole());
    }

    private function group(School $school, string $name): LevelCategory
    {
        return $this->within($school, fn () => $school->levelCategories()->where('name', $name)->sole());
    }

    private function termSetId(School $school, string $name): int
    {
        return $this->within($school, fn () => $school->termSets()->where('name', $name)->value('id'));
    }

    /**
     * Every grade level, archived ones included, in teaching order.
     *
     * @return list<string>
     */
    private function order(School $school): array
    {
        return $this->within($school, fn () => GradeLevel::query()->inTeachingOrder()->pluck('name')->all());
    }

    public function test_the_screen_shows_groups_in_order_with_term_sets_and_levels(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)
            ->get($school->url('grade-levels'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('School/GradeLevels/Index')
                ->has('categories', 4)
                ->where('categories.0.name', 'Kindergarten')
                ->where('categories.2.name', 'Junior High School')
                ->where('categories.3.name', 'Senior High School')
                ->where('categories.2.term_set_id', $this->termSetId($school, 'Quarters'))
                ->where('categories.3.term_set_id', $this->termSetId($school, 'Semesters'))
                ->has('categories.2.grade_levels', 4)
                // Numbered across every group: Kinder is 1, so Grade 7 is 8.
                ->where('categories.2.grade_levels.0.name', 'Grade 7')
                ->where('categories.2.grade_levels.0.number', 8)
                ->where('categories.3.grade_levels.1.number', 13)
                ->has('termSets', 2)
                ->where('runningYearName', '2026-2027')
                ->where('upcomingYearName', null));
    }

    public function test_the_screen_names_the_graduating_grade(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->actingAs($admin)
            ->get($school->url('grade-levels'))
            ->assertInertia(fn ($page) => $page->where('graduatingGrade', 'Grade 12'));

        // Archived, Grade 12 is no longer where anyone graduates, and is not shown.
        $this->within($school, fn () => $this->level($school, 'Grade 12')->update(['archived_at' => now()]));

        $this->actingAs($admin)
            ->get($school->url('grade-levels'))
            ->assertInertia(fn ($page) => $page
                ->where('graduatingGrade', 'Grade 11')
                ->has('categories.3.grade_levels', 1));
    }

    public function test_a_group_and_a_grade_level_can_be_added_and_renamed(): void
    {
        [$school, $admin] = $this->openSchool();
        $picture = $this->picture($school, $admin);
        $shs = $this->at($picture, 'Senior High School');

        $picture[$shs]['name'] = 'Senior High';
        $picture[$shs]['grade_levels'][1]['name'] = 'Grade Twelve';
        $picture[] = [
            'id' => null,
            'name' => 'College',
            'term_set_id' => $this->termSetId($school, 'Semesters'),
            'grade_levels' => [['id' => null, 'name' => '1st Year']],
        ];

        $this->save($school, $admin, $picture)
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Your grade levels have been saved.');

        $this->actingAs($admin)->post($school->url('logout'));

        $this->actingAs($admin)
            ->get($school->url('grade-levels'))
            ->assertInertia(fn ($page) => $page
                ->has('categories', 5)
                ->where('categories.3.name', 'Senior High')
                ->where('categories.3.grade_levels.1.name', 'Grade Twelve')
                ->where('categories.4.name', 'College')
                ->where('categories.4.grade_levels.0.name', '1st Year')
                ->where('graduatingGrade', '1st Year'));
    }

    public function test_renaming_a_level_keeps_its_id_sections_and_price_lists(): void
    {
        [$school, $admin] = $this->openSchool();
        $grade10 = $this->level($school, 'Grade 10');
        $yearId = $this->within($school, fn () => $school->activeSchoolYear()->value('id'));

        $this->actingAs($admin)->post(
            $school->url("sections/{$yearId}"),
            $this->sectionsPayload($school, $yearId, [['id' => null, 'grade_level_id' => $grade10->id, 'name' => 'Rizal']]),
        )->assertSessionHasNoErrors();

        $priceList = $this->within($school, fn () => FeeSchedule::factory()->create([
            'school_id' => $school->id,
            'school_year_id' => $yearId,
            'grade_level_id' => $grade10->id,
        ]));

        $picture = $this->picture($school, $admin);
        $jhs = $this->at($picture, 'Junior High School');
        $position = array_search($grade10->id, array_column($picture[$jhs]['grade_levels'], 'id'), true);
        $picture[$jhs]['grade_levels'][$position]['name'] = 'Grade Ten';

        $this->save($school, $admin, $picture)->assertSessionHasNoErrors();

        $this->within($school, function () use ($grade10, $priceList) {
            $this->assertSame('Grade Ten', $grade10->fresh()->name);
            $this->assertSame(1, GradeLevel::query()->whereKey($grade10->id)->count(), 'The level was replaced by a new row.');
            $this->assertSame($grade10->id, Section::sole()->grade_level_id, 'The section did not stay with its grade level.');
            $this->assertSame($grade10->id, $priceList->fresh()->grade_level_id);
            $this->assertSame(1, FeeSchedule::count());
        });
    }

    public function test_groups_and_levels_reorder_and_a_level_moves_group_keeping_its_sections_and_price_lists(): void
    {
        [$school, $admin] = $this->openSchool();
        $grade10 = $this->level($school, 'Grade 10');

        $yearId = $this->within($school, fn () => $school->activeSchoolYear()->value('id'));

        $this->actingAs($admin)->post(
            $school->url("sections/{$yearId}"),
            $this->sectionsPayload($school, $yearId, [['id' => null, 'grade_level_id' => $grade10->id, 'name' => 'Rizal']]),
        )->assertSessionHasNoErrors();

        $priceList = $this->within($school, fn () => FeeSchedule::factory()->create([
            'school_id' => $school->id,
            'school_year_id' => $school->activeSchoolYear()->value('id'),
            'grade_level_id' => $grade10->id,
        ]));

        // Grade 10 moves to the top of Senior High, and Elementary swaps with Kindergarten.
        $picture = $this->picture($school, $admin);
        $jhs = $this->at($picture, 'Junior High School');
        $shs = $this->at($picture, 'Senior High School');
        $moved = array_pop($picture[$jhs]['grade_levels']);
        array_unshift($picture[$shs]['grade_levels'], $moved);
        [$picture[0], $picture[1]] = [$picture[1], $picture[0]];

        $this->save($school, $admin, $picture)->assertSessionHasNoErrors();

        $this->assertSame([
            'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6',
            'Kinder',
            'Grade 7', 'Grade 8', 'Grade 9',
            'Grade 10', 'Grade 11', 'Grade 12',
        ], $this->order($school));

        $this->within($school, function () use ($school, $grade10, $priceList) {
            $this->assertSame($this->group($school, 'Senior High School')->id, $grade10->fresh()->level_category_id);
            $this->assertSame($grade10->id, Section::sole()->grade_level_id, 'The section did not stay with its grade level.');
            $this->assertSame($grade10->id, $priceList->fresh()->grade_level_id);
        });
    }

    public function test_archived_levels_and_groups_keep_their_place_through_a_reorder(): void
    {
        [$school, $admin] = $this->openSchool();

        $this->within($school, function () use ($school) {
            $this->level($school, 'Grade 8')->update(['archived_at' => now()]);
            $this->group($school, 'Kindergarten')->update(['archived_at' => now()]);
        });

        // Junior High reversed, with Grade 8 out of sight; groups reversed, with Kindergarten out of sight.
        $picture = $this->picture($school, $admin);
        $jhs = $this->at($picture, 'Junior High School');
        $picture[$jhs]['grade_levels'] = array_reverse($picture[$jhs]['grade_levels']);
        $picture = array_reverse($picture);

        $this->save($school, $admin, $picture)->assertSessionHasNoErrors();

        /*
         * Grade 8 stays straight after Grade 7, the row it followed. Nothing
         * stood before Kindergarten, so it goes to the top.
         */
        $this->assertSame([
            'Kinder',
            'Grade 11', 'Grade 12',
            'Grade 10', 'Grade 9', 'Grade 7', 'Grade 8',
            'Grade 1', 'Grade 2', 'Grade 3', 'Grade 4', 'Grade 5', 'Grade 6',
        ], $this->order($school));

        // Grade 7 moves out of Junior High, so Grade 8 follows the row before it, Grade 9.
        $picture = $this->picture($school, $admin);
        $jhs = $this->at($picture, 'Junior High School');
        $grade7 = array_pop($picture[$jhs]['grade_levels']);
        $picture[$this->at($picture, 'Elementary')]['grade_levels'][] = $grade7;

        $this->save($school, $admin, $picture)->assertSessionHasNoErrors();

        $this->assertSame(
            ['Grade 10', 'Grade 9', 'Grade 8'],
            $this->within($school, fn () => $this->group($school, 'Junior High School')->gradeLevels()->pluck('name')->all()),
        );
    }

    public function test_a_groups_term_set_change_reaches_only_years_not_started(): void
    {
        [$school, $admin] = $this->openSchool();
        $quarters = $this->termSetId($school, 'Quarters');
        $semesters = $this->termSetId($school, 'Semesters');

        $this->actingAs($admin)->post($school->url('school-years'), $this->schoolYearPayload($school, [
            'name' => '2027-2028',
            'starts_on' => '2027-06-01',
            'ends_on' => '2028-03-31',
            'terms' => $this->within($school, fn () => $school->termsInUse()->map(fn ($term) => [
                'term_id' => $term->id,
                'starts_on' => '2027-06-01',
                'ends_on' => '2027-08-31',
            ])->all()),
        ]))->assertSessionHasNoErrors();

        // Senior High moves onto Quarters, so nothing uses Semesters any more.
        $picture = $this->picture($school, $admin);
        $picture[$this->at($picture, 'Senior High School')]['term_set_id'] = $quarters;

        $this->save($school, $admin, $picture)->assertSessionHasNoErrors();

        $this->within($school, function () use ($school, $quarters, $semesters) {
            $running = $school->activeSchoolYear()->sole();
            $upcoming = $school->schoolYears()->where('name', '2027-2028')->sole();

            $this->assertContains($semesters, $school->termsInUse($running)->pluck('term_set_id')->all());
            $this->assertSame([$quarters], $school->termsInUse($upcoming)->pluck('term_set_id')->unique()->values()->all());
        });

        $this->actingAs($admin)
            ->get($school->url('grade-levels'))
            ->assertInertia(fn ($page) => $page
                ->where('categories.3.term_set_id', $quarters)
                ->where('categories.3.running_term_set_id', $semesters)
                ->where('upcomingYearName', '2027-2028'));
    }

    public function test_another_schools_term_set_is_refused(): void
    {
        [$school, $admin] = $this->openSchool();
        $other = $this->school(['subdomain' => 'other']);
        $theirTermSet = $this->within($other, fn () => TermSet::factory()->create(['school_id' => $other->id]));

        $picture = $this->picture($school, $admin);
        $shs = $this->at($picture, 'Senior High School');
        $picture[$shs]['term_set_id'] = $theirTermSet->id;

        $this->save($school, $admin, $picture)->assertSessionHasErrors([
            "categories.{$shs}.term_set_id" => 'Choose one of the sets of terms your school has.',
        ]);

        $this->assertSame(
            $this->termSetId($school, 'Semesters'),
            $this->group($school, 'Senior High School')->term_set_id,
        );
    }

    public function test_empty_group_and_level_names_are_refused(): void
    {
        [$school, $admin] = $this->openSchool();
        $picture = $this->picture($school, $admin);
        $picture[0]['name'] = '';
        $picture[1]['grade_levels'][0]['name'] = '';

        $this->save($school, $admin, $picture)->assertSessionHasErrors([
            'categories.0.name' => 'Give every group a name.',
            'categories.1.grade_levels.0.name' => 'Give every grade level a name.',
        ]);

        $this->assertSame('Kindergarten', $this->group($school, 'Kindergarten')->name);
    }

    public function test_names_over_255_characters_and_a_missing_term_set_are_refused(): void
    {
        [$school, $admin] = $this->openSchool();
        $picture = $this->picture($school, $admin);
        $picture[0]['name'] = str_repeat('a', 256);
        $picture[1]['grade_levels'][0]['name'] = str_repeat('b', 256);
        $picture[2]['term_set_id'] = null;

        $this->save($school, $admin, $picture)
            ->assertSessionHasErrors([
                'categories.0.name',
                'categories.1.grade_levels.0.name',
                'categories.2.term_set_id' => 'Say which set of terms every group follows.',
            ]);

        $this->assertSame('Kindergarten', $this->group($school, 'Kindergarten')->name);

        // A name of exactly 255 is fine.
        $picture = $this->picture($school, $admin);
        $picture[0]['name'] = str_repeat('a', 255);

        $this->save($school, $admin, $picture)->assertSessionHasNoErrors();
    }

    public function test_a_picture_missing_an_in_use_level_is_refused_and_nothing_changes(): void
    {
        [$school, $admin] = $this->openSchool();
        $before = $this->order($school);

        $picture = $this->picture($school, $admin);
        $jhs = $this->at($picture, 'Junior High School');
        array_pop($picture[$jhs]['grade_levels']);
        $picture[0]['name'] = 'Renamed';

        $this->save($school, $admin, $picture)
            ->assertSessionHasErrors(['categories' => SaveGradeLevels::OUT_OF_DATE]);

        // A missing group is refused the same way.
        $picture = $this->picture($school, $admin);
        array_pop($picture);

        $this->save($school, $admin, $picture)
            ->assertSessionHasErrors(['categories' => SaveGradeLevels::OUT_OF_DATE]);

        $this->assertSame($before, $this->order($school));
        $this->assertSame(4, $this->within($school, fn () => LevelCategory::query()->inUse()->count()));
        $this->assertSame(0, $this->within($school, fn () => GradeLevel::query()->whereNotNull('archived_at')->count()));
        $this->assertSame('Kindergarten', $this->within($school, fn () => LevelCategory::query()->orderBy('position')->value('name')));
    }

    public function test_a_picture_repeating_a_level_or_group_id_is_refused(): void
    {
        [$school, $admin] = $this->openSchool();

        $picture = $this->picture($school, $admin);
        $picture[0]['grade_levels'][] = $picture[1]['grade_levels'][0];

        $this->save($school, $admin, $picture)
            ->assertSessionHasErrors(['categories' => SaveGradeLevels::OUT_OF_DATE]);

        $picture = $this->picture($school, $admin);
        $picture[] = [...$picture[0], 'grade_levels' => [['id' => null, 'name' => 'Kinder 2']]];

        $this->save($school, $admin, $picture)
            ->assertSessionHasErrors(['categories' => SaveGradeLevels::OUT_OF_DATE]);

        $this->assertSame(13, $this->within($school, fn () => GradeLevel::count()));
    }

    public function test_an_id_from_another_school_is_refused(): void
    {
        [$school, $admin] = $this->openSchool();
        $other = $this->school(['subdomain' => 'other']);
        [$theirGroup, $theirLevel] = $this->within($other, function () use ($other) {
            $group = LevelCategory::factory()->create(['school_id' => $other->id, 'name' => 'Theirs']);

            return [$group, GradeLevel::factory()->create(['level_category_id' => $group->id, 'name' => 'Their grade'])];
        });

        // Their grade level pulled into one of my groups.
        $picture = $this->picture($school, $admin);
        $picture[0]['grade_levels'][] = ['id' => $theirLevel->id, 'name' => 'Taken'];

        $this->save($school, $admin, $picture)
            ->assertSessionHasErrors(['categories' => SaveGradeLevels::OUT_OF_DATE]);

        // Their group renamed as one of mine.
        $picture = $this->picture($school, $admin);
        $picture[] = ['id' => $theirGroup->id, 'name' => 'Taken', 'term_set_id' => $picture[0]['term_set_id'], 'grade_levels' => [['id' => null, 'name' => 'New']]];

        $this->save($school, $admin, $picture)
            ->assertSessionHasErrors(['categories' => SaveGradeLevels::OUT_OF_DATE]);

        $this->within($other, function () use ($other, $theirGroup, $theirLevel) {
            $this->assertSame('Their grade', $theirLevel->fresh()->name);
            $this->assertSame($theirGroup->id, $theirLevel->fresh()->level_category_id);
            $this->assertSame(['Theirs'], $other->levelCategories()->pluck('name')->all());
        });
    }

    public function test_a_level_archived_after_validation_is_not_rewritten_by_the_save(): void
    {
        [$school, $admin] = $this->openSchool();
        $picture = $this->picture($school, $admin);
        $jhs = $this->at($picture, 'Junior High School');
        $picture[$jhs]['grade_levels'][1]['name'] = 'Renamed Grade 8';
        $picture[0]['name'] = 'Renamed Kindergarten';

        // The request passed; the archive lands before the writer takes its lock.
        $this->within($school, function () use ($school, $picture) {
            $this->level($school, 'Grade 8')->update(['archived_at' => now()]);

            try {
                app(SaveGradeLevels::class)->save($school, $picture);
                $this->fail('A picture naming an archived level was written.');
            } catch (ValidationException $refused) {
                $this->assertSame([SaveGradeLevels::OUT_OF_DATE], $refused->errors()['categories']);
            }

            $this->assertSame('Grade 8', $school->gradeLevels()->whereNotNull('archived_at')->sole()->name);
            $this->assertSame(0, $school->levelCategories()->where('name', 'like', 'Renamed%')->count());
        });
    }

    public function test_a_group_added_during_a_running_year_is_recorded_for_it(): void
    {
        [$school, $admin] = $this->openSchool();
        $semesters = $this->termSetId($school, 'Semesters');

        $picture = $this->picture($school, $admin);
        $picture[] = [
            'id' => null,
            'name' => 'College',
            'term_set_id' => $semesters,
            'grade_levels' => [['id' => null, 'name' => '1st Year']],
        ];

        $this->save($school, $admin, $picture)->assertSessionHasNoErrors();

        $this->within($school, function () use ($school, $semesters) {
            $college = $this->group($school, 'College');
            $recorded = $school->activeSchoolYear()->sole()->levelCategoryTermSets()
                ->where('level_category_id', $college->id)
                ->sole();

            $this->assertSame($semesters, $recorded->term_set_id);
        });
    }

    public function test_registrar_can_use_it(): void
    {
        [$school] = $this->openSchool();
        $registrar = $this->staffWith($school, 'Registrar');

        $this->actingAs($registrar)
            ->get($school->url('grade-levels'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page->component('School/GradeLevels/Index'));

        $picture = $this->picture($school, $registrar);
        $picture[0]['name'] = 'Kinder Department';

        $this->save($school, $registrar, $picture)->assertSessionHasNoErrors();

        $this->assertSame('Kinder Department', $this->within($school, fn () => $school->levelCategories()->value('name')));
    }

    public function test_without_the_permission_the_screen_and_save_are_refused(): void
    {
        [$school, $admin] = $this->openSchool();
        $picture = $this->picture($school, $admin);
        $picture[0]['name'] = 'Changed';
        $cashier = $this->staffWith($school, 'Cashier');

        $this->actingAs($cashier)->get($school->url('grade-levels'))->assertRedirect($school->url());
        $this->save($school, $cashier, $picture)->assertForbidden();

        $this->assertSame('Kindergarten', $this->within($school, fn () => $school->levelCategories()->value('name')));
    }

    public function test_a_school_in_setup_is_sent_to_the_wizard(): void
    {
        [$school, $admin] = $this->schoolAt(SetupStep::SchoolYear);

        $this->actingAs($admin)->get($school->url('grade-levels'))->assertRedirect($school->url('setup'));
        $this->actingAs($admin)
            ->post($school->url('grade-levels'), ['categories' => $this->categoriesPayload($school)])
            ->assertRedirect($school->url('setup'));
    }
}
