<?php

namespace App\Enums;

/**
 * Where an application stands.
 *
 * Every application starts as Submitted, and staff decide it once: Approved
 * or Declined. A decision is final. A declined family applies again, and an
 * approval made by mistake is undone at enrollment.
 */
enum ApplicationStatus: string
{
    case Submitted = 'submitted';
    case Approved = 'approved';
    case Declined = 'declined';

    /**
     * How the status reads on a screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::Approved => 'Approved',
            self::Declined => 'Declined',
        };
    }

    /**
     * Which badge colour the status is shown in.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Submitted => 'info',
            self::Approved => 'success',
            self::Declined => 'neutral',
        };
    }

    public function isDecided(): bool
    {
        return $this !== self::Submitted;
    }
}
