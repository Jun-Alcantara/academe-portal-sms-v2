<?php

namespace App\Setup;

use App\Enums\SetupStep;
use App\Models\School;

/**
 * The props every step of the setup wizard shares: who the school is, which
 * steps there are, and how far along this one is.
 *
 * Built in one place so the progress bar cannot say one thing on step three
 * and something else on step four.
 */
class WizardProps
{
    /**
     * @return array<string, mixed>
     */
    public static function for(School $school, SetupStep $step): array
    {
        /*
         * No 'school' key here on purpose. HandleInertiaRequests already
         * shares one with every page, and a page prop of the same name would
         * quietly replace it, dropping the status the type says is there.
         */
        return [
            'step' => [
                'value' => $step->value,
                'label' => $step->label(),
                'description' => $step->description(),
                'minutes' => $step->minutes(),
                'illustration' => $step->illustration(),
                'number' => $step->number(),
                'total' => SetupStep::count(),
            ],
            /*
             * Every step, so the bar can show what is behind and what is
             * ahead. A step that is not open carries no link. The server
             * refuses it anyway, and offering a dead link is worse than
             * offering none.
             */
            'steps' => array_map(fn (SetupStep $each) => [
                'value' => $each->value,
                'label' => $each->label(),
                'description' => $each->description(),
                'illustration' => $each->illustration(),
                'number' => $each->number(),
                'done' => $school->setup_step !== null && ! $each->isAfter($school->setup_step),
                'current' => $each === $step,
                'url' => $school->canOpenSetupStep($each) ? route('school.setup.'.$each->value) : null,
            ], SetupStep::cases()),
            'logoutUrl' => route('school.logout'),
        ];
    }
}
