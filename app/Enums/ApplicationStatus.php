<?php

namespace App\Enums;

/**
 * Where an application stands.
 *
 * Every application starts as Submitted. Before deciding, staff may send it
 * back to the family for changes, which the family sends again as Submitted,
 * or put it on the waiting list. Both stay open: staff can still approve,
 * decline or send back from either. Approved and Declined are final. A
 * declined family applies again, and an approval made by mistake is undone
 * at enrollment.
 */
enum ApplicationStatus: string
{
    case Submitted = 'submitted';
    case NeedsChanges = 'needs_changes';
    case WaitingList = 'waiting_list';
    case Approved = 'approved';
    case Declined = 'declined';

    /**
     * How the status reads on a screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Submitted => 'Submitted',
            self::NeedsChanges => 'Needs changes',
            self::WaitingList => 'Waiting list',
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
            self::NeedsChanges, self::WaitingList => 'warning',
            self::Approved => 'success',
            self::Declined => 'neutral',
        };
    }

    /** Approved or Declined: nothing more can happen to it here. */
    public function isDecided(): bool
    {
        return $this === self::Approved || $this === self::Declined;
    }
}
