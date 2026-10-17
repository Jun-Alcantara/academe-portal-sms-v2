<?php

namespace App\Http\Controllers\School\Setup;

use App\Enums\SetupStep;
use App\Http\Requests\School\Setup\UpdateGradeLevelsRequest;
use App\Models\LevelCategory;
use App\Models\TermSet;
use App\Setup\SyncLevelCategories;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

/**
 * Step four: the grade levels the school teaches, lowest to highest.
 *
 * The order set here is the only thing in the system that knows how grades
 * follow one another — including across groups, so the level after the last
 * Elementary one is the first High School one, and the last in the whole
 * order is where students graduate.
 */
class GradeLevelsController extends SetupStepController
{
    public function __construct(private readonly SyncLevelCategories $sync) {}

    protected function step(): SetupStep
    {
        return SetupStep::GradeLevels;
    }

    public function show(): Response
    {
        $school = $this->school();

        return $this->render('GradeLevels', [
            'categories' => $school->levelCategories()->with('gradeLevels')->get()
                ->map(fn (LevelCategory $category) => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'term_set_id' => $category->term_set_id,
                    'grade_levels' => $category->gradeLevels->map(fn ($level) => [
                        'id' => $level->id,
                        'name' => $level->name,
                    ])->all(),
                ]),
            'termSets' => $school->termSets()->get()
                ->map(fn (TermSet $termSet) => [
                    'id' => $termSet->id,
                    'name' => $termSet->name,
                ]),
        ]);
    }

    public function update(UpdateGradeLevelsRequest $request): RedirectResponse
    {
        $this->sync->sync($this->school(), $request->validated('categories'));

        return $this->continue();
    }
}
