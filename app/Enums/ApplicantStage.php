<?php

namespace App\Enums;

/**
 * Where an application stands as staff read it: its own decision, and,
 * once approved, whether its student has been enrolled for that year.
 *
 * Worked out, never stored. The application keeps only its decision
 * (ApplicationStatus); Enrolled comes from the student's yearly record, so
 * cancelling an enrollment puts the application back to Approved by itself.
 * See Application::stage() and Application::scopeInStage().
 */
enum ApplicantStage: string
{
    case Waiting = 'waiting';
    case Approved = 'approved';
    case Enrolled = 'enrolled';
    case Declined = 'declined';

    /**
     * How the stage reads on a screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Waiting => 'Waiting for approval',
            self::Approved => 'Approved',
            self::Enrolled => 'Enrolled',
            self::Declined => 'Declined',
        };
    }

    /**
     * Which badge colour the stage is shown in: amber while something is
     * still for staff to do, green once the student is in.
     */
    public function tone(): string
    {
        return match ($this) {
            self::Waiting => 'warning',
            self::Approved => 'info',
            self::Enrolled => 'success',
            self::Declined => 'neutral',
        };
    }

    /**
     * The stages as the list's filter offers them, in the order they happen.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $stage) => ['value' => $stage->value, 'label' => $stage->label()], self::cases());
    }
}
