<?php

namespace App\Http\Controllers\School\Setup;

use App\Enums\SetupStep;
use App\Http\Requests\School\Setup\UpdateTermSetsRequest;
use App\Models\TermSet;
use App\Setup\SyncTermSets;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

/**
 * Step three: name the terms the school teaches in.
 *
 * Names only. A term's dates change every year while its name does not, so
 * the dates are asked for once a school year exists — two steps further on.
 */
class TermSetsController extends SetupStepController
{
    public function __construct(private readonly SyncTermSets $sync) {}

    protected function step(): SetupStep
    {
        return SetupStep::TermSets;
    }

    public function show(): Response
    {
        return $this->render('TermSets', [
            'termSets' => $this->school()->termSets()->with('terms')->get()
                ->map(fn (TermSet $termSet) => [
                    'id' => $termSet->id,
                    'name' => $termSet->name,
                    'terms' => $termSet->terms->map(fn ($term) => [
                        'id' => $term->id,
                        'name' => $term->name,
                    ])->all(),
                ]),
        ]);
    }

    public function update(UpdateTermSetsRequest $request): RedirectResponse
    {
        $this->sync->sync($this->school(), $request->validated('term_sets'));

        return $this->continue();
    }
}
