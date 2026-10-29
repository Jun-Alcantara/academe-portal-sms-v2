<?php

namespace App\Enums;

/**
 * One step in an application's back and forth between the family and the
 * school. The values are stored, so they must never be renamed.
 */
enum ApplicationEventKind: string
{
    case Sent = 'sent';
    case SentBack = 'sent_back';
    case Waitlisted = 'waitlisted';
    case Changed = 'changed';
    case Approved = 'approved';
    case Declined = 'declined';

    /**
     * How the step reads in the history.
     */
    public function label(): string
    {
        return match ($this) {
            self::Sent => 'Application sent',
            self::SentBack => 'Sent back for changes',
            self::Waitlisted => 'Put on the waiting list',
            self::Changed => 'Changes sent',
            self::Approved => 'Approved',
            self::Declined => 'Declined',
        };
    }

    /**
     * What the note on this step is, as staff read it.
     */
    public function noteLabel(): string
    {
        return $this === self::Declined ? 'Reason sent to the family' : 'Note to the family';
    }

    /** Taken by the family rather than by staff. */
    public function isFamilys(): bool
    {
        return $this === self::Sent || $this === self::Changed;
    }
}
