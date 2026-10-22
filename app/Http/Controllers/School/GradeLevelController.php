<?php

namespace App\Http\Controllers\School;

use App\GradeLevels\GradeLevelsProps;
use App\GradeLevels\SaveGradeLevels;
use App\Http\Controllers\Controller;
use App\Http\Requests\School\SaveGradeLevelsRequest;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A school's grade level groups and grade levels, after setup has finished.
 *
 * The setup wizard decides them first. This is where a school that opens a
 * new department, renames a group or finds its grades in the wrong order
 * puts that right, all year round.
 *
 * The order kept here is what decides each student's next grade level, so
 * nothing is ever removed by a save: a grade level is only ever archived,
 * and that is an action of its own.
 */
class GradeLevelController extends Controller
{
    public function __construct(private readonly SaveGradeLevels $saver) {}

    public function index(): Response
    {
        return Inertia::render(
            'School/GradeLevels/Index',
            GradeLevelsProps::for(app(CurrentSchool::class)->getOrFail()),
        );
    }

    public function save(SaveGradeLevelsRequest $request): RedirectResponse
    {
        $this->saver->save(app(CurrentSchool::class)->getOrFail(), $request->validated('categories'));

        return back()->with('status', 'Your grade levels have been saved.');
    }
}
