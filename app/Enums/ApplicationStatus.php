<?php

namespace App\Enums;

/**
 * Where an application stands.
 *
 * Every application starts as Submitted. Approving and declining come with
 * review (SV-023).
 */
enum ApplicationStatus: string
{
    case Submitted = 'submitted';

    /**
     * How the status reads on a screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
        };
    }
}
