<?php

namespace App\Http\Controllers\School\Setup;

use App\Enums\SetupStep;
use App\Http\Requests\School\Setup\UpdateStartingPointRequest;
use App\Models\SetupTemplate;
use App\Setup\SetupTemplateCopier;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

/**
 * Step two: start from a ready-made setup, or build everything by hand.
 *
 * Picking one copies its terms and grade levels into the school, so the two
 * steps after this arrive filled in and only need checking. What is copied
 * belongs to the school from that moment, and editing it later changes nothing
 * for the template or for any other school.
 */
class StartingPointController extends SetupStepController
{
    public function __construct(private readonly SetupTemplateCopier $copier) {}

    protected function step(): SetupStep
    {
        return SetupStep::Template;
    }

    public function show(): Response
    {
        $school = $this->school();

        return $this->render('StartingPoint', [
            'templates' => SetupTemplate::query()
                ->with(['termSets.terms', 'levelCategories.gradeLevels'])
                ->orderBy('position')
                ->get()
                ->map(fn (SetupTemplate $template) => [
                    'id' => $template->id,
                    'name' => $template->name,
                    /*
                     * Summarised rather than listed in full: the point of
                     * this screen is choosing, and the next two steps show
                     * every row in detail anyway.
                     */
                    'termSets' => $template->termSets->pluck('name')->all(),
                    'categories' => $template->levelCategories->map(fn ($category) => [
                        'name' => $category->name,
                        'gradeLevels' => $category->gradeLevels->pluck('name')->all(),
                    ])->all(),
                ]),
            /*
             * The answer already given, in the same shape the form sends
             * back. Empty means nothing has been chosen yet, which is not
             * the same as having chosen to start from scratch.
             */
            'chosen' => match (true) {
                SetupStep::Template->isAfter($school->setup_step) => '',
                $school->setup_template_id === null => UpdateStartingPointRequest::SCRATCH,
                default => (string) $school->setup_template_id,
            },
            /*
             * What re-choosing would destroy, so the warning can be specific
             * rather than ominous.
             */
            'wouldReplace' => [
                'termSets' => $school->termSets()->count(),
                'gradeLevels' => $school->gradeLevels()->count(),
                'sections' => $school->sections()->count(),
            ],
        ]);
    }

    public function update(UpdateStartingPointRequest $request): RedirectResponse
    {
        $school = $this->school();
        $template = $request->template();

        /*
         * Re-opening this step and pressing on with the same answer must not
         * rebuild a school that has been edited by hand since. Only an
         * actual change of mind replaces anything.
         */
        if (! $this->copier->isAlreadyApplied($school, $template)) {
            $this->copier->applyTo($school, $template);
        }

        return $this->continue();
    }
}
