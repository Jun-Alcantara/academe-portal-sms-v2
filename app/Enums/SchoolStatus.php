<?php

namespace App\Enums;

/**
 * Where a school is in its onboarding.
 *
 * A school is created as PendingSetup and stays there until its school year,
 * grade levels and sections are filled in. Nothing in the onboarding work
 * makes a school Active — only the setup work can, which is why there is no
 * method here that moves it.
 */
enum SchoolStatus: string
{
    case PendingSetup = 'pending_setup';
    case Active = 'active';

    /**
     * How the status reads on a screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::PendingSetup => 'Pending setup',
            self::Active => 'Active',
        };
    }

    /**
     * Whether the school is still being set up and its staff should be held
     * on the setup screen rather than let into the rest of the system.
     */
    public function isPendingSetup(): bool
    {
        return $this === self::PendingSetup;
    }
}
