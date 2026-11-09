<?php

namespace App\Http\Controllers\School\Setup;

use App\Enums\SetupStep;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Setup\WizardProps;
use App\Tenancy\CurrentSchool;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What every step of the setup wizard shares.
 *
 * Each step renders with the same surrounding props and finishes the same
 * way: record that it is done, move to the next one. Keeping both here is
 * what stops one step quietly forgetting to record itself and stranding the
 * admin on a wizard that never advances.
 */
abstract class SetupStepController extends Controller
{
    abstract protected function step(): SetupStep;

    protected function school(): School
    {
        return app(CurrentSchool::class)->getOrFail();
    }

    /**
     * @param  array<string, mixed>  $props
     */
    protected function render(string $page, array $props = []): Response
    {
        return Inertia::render(
            'School/Setup/'.$page,
            WizardProps::for($this->school(), $this->step()) + $props,
        );
    }

    /**
     * Mark this step done and move on, with a short note that it saved.
     *
     * Recorded before redirecting, so a browser closed on the way to the next
     * screen still comes back to the right place.
     */
    protected function continue(): RedirectResponse
    {
        $school = $this->school();
        $school->completeSetupStep($this->step());

        $next = $this->step()->next();

        return redirect()
            ->route($next === null ? 'school.dashboard' : 'school.setup.'.$next->value)
            ->with('status', $this->step()->savedMessage());
    }
}
