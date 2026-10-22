<?php

namespace App\Enums;

/**
 * Where a school year sits in its life.
 *
 * A school has only one active year at a time, kept by a unique index on
 * school_years rather than by trust. An upcoming year becomes active once the
 * current one is closed, and a closed year cannot be reopened.
 */
enum SchoolYearStatus: string
{
    case Upcoming = 'upcoming';
    case Active = 'active';
    case Closed = 'closed';

    /**
     * How the status reads on a screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Upcoming => 'Upcoming',
            self::Active => 'Active',
            self::Closed => 'Closed',
        };
    }

    /**
     * Whether a year in this status can still be changed. A closed year is
     * a record of what happened, so nothing writes to it.
     */
    public function allowsChanges(): bool
    {
        return $this !== self::Closed;
    }
}
