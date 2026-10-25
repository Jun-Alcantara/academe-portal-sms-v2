<?php

namespace App\Enums;

/**
 * Where a student stands in one school year. Every status belongs to a
 * yearly record (StudentYear), never to the student as a whole.
 *
 * Only the first two exist yet. Dropped, Transferred out, Withdrawn, Not
 * returning and Graduated arrive with the cards that set them, as more
 * cases here; the values are stored, so they must never be renamed.
 */
enum StudentStatus: string
{
    case PendingEnrollment = 'pending_enrollment';
    case Enrolled = 'enrolled';

    /**
     * How the status reads on a screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::PendingEnrollment => 'Pending enrollment',
            self::Enrolled => 'Enrolled',
        };
    }

    /**
     * Which badge colour the status is shown in.
     */
    public function tone(): string
    {
        return match ($this) {
            self::PendingEnrollment => 'warning',
            self::Enrolled => 'success',
        };
    }

    /**
     * The statuses as the list's filter offers them.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $status) => ['value' => $status->value, 'label' => $status->label()], self::cases());
    }
}
