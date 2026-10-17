<?php

namespace App\Enums;

/**
 * The steps a school admin works through before their school goes live.
 *
 * A school records the furthest step it has *completed*, so the step to show
 * is the one after it, and a school that has completed nothing starts at the
 * beginning. Recorded rather than worked out from the data, because "chose to
 * start from scratch" and "skipped sections" are both indistinguishable from
 * having done nothing.
 *
 * The order of the cases is the order of the wizard. Nothing else defines it.
 */
enum SetupStep: string
{
    case SchoolDetails = 'school_details';
    case Template = 'template';
    case TermSets = 'term_sets';
    case GradeLevels = 'grade_levels';
    case SchoolYear = 'school_year';
    case Sections = 'sections';
    case Finish = 'finish';

    /**
     * How the step reads on screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::SchoolDetails => 'School details',
            self::Template => 'Starting point',
            self::TermSets => 'Terms',
            self::GradeLevels => 'Grade levels',
            self::SchoolYear => 'School year',
            self::Sections => 'Sections',
            self::Finish => 'Finish',
        };
    }

    /**
     * A one-line description of what the step asks for.
     */
    public function description(): string
    {
        return match ($this) {
            self::SchoolDetails => 'Check your school\'s name, code and logo.',
            self::Template => 'Start from a ready-made setup, or build your own.',
            self::TermSets => 'Name the terms your school teaches in.',
            self::GradeLevels => 'List the grade levels you teach, lowest to highest.',
            self::SchoolYear => 'Set this school year and the dates of its terms.',
            self::Sections => 'Add the sections under each grade level.',
            self::Finish => 'Check everything over and open the school.',
        };
    }

    /**
     * Its place in the wizard, counting from one, for "step 3 of 7".
     */
    public function number(): int
    {
        return array_search($this, self::cases(), strict: true) + 1;
    }

    /**
     * How many steps there are in all.
     */
    public static function count(): int
    {
        return count(self::cases());
    }

    /**
     * The step after this one, or null at the end.
     */
    public function next(): ?self
    {
        return self::cases()[$this->number()] ?? null;
    }

    /**
     * Whether this step comes later in the wizard than another. A null other
     * means nothing has been completed, so every step comes after it.
     */
    public function isAfter(?self $other): bool
    {
        return $other === null || $this->number() > $other->number();
    }

    /**
     * The step to show, given the furthest one completed.
     *
     * A school that has completed the last step has finished setup and should
     * not be in the wizard at all, so this never returns null — the caller
     * would already have sent them to the dashboard.
     */
    public static function after(?self $completed): self
    {
        return $completed?->next() ?? ($completed === null ? self::SchoolDetails : self::Finish);
    }
}
