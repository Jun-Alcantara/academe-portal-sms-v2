<?php

namespace App\Enrollment;

use App\Admission\AdmissionOffer;
use App\Models\FeeScheduleItem;
use App\Models\School;
use App\Models\Section;
use App\Models\StudentYear;
use Illuminate\Support\Collection;

/**
 * What the enroll screen may offer for one yearly record: the sections of
 * its grade level in its year, the plans complete for that grade level, and
 * the sizes to pick for anything that comes in sizes.
 *
 * The same answer draws the screen and checks what it sends, so the screen
 * can never offer something the save would refuse, or the other way round.
 */
class EnrollmentChoices
{
    public function __construct(private readonly AdmissionOffer $offer) {}

    /**
     * The sections of the record's grade level in its school year, with
     * their advisers and how many students are already in each (as
     * student_years_count), A to Z.
     *
     * A full section is still offered. The screen warns, and the school
     * decides: schools do squeeze one more in.
     *
     * @return Collection<int, Section>
     */
    public function sections(StudentYear $record): Collection
    {
        return Section::query()
            ->where('school_year_id', $record->school_year_id)
            ->where('grade_level_id', $record->grade_level_id)
            ->with('adviser')
            ->withCount('studentYears')
            ->orderBy('name')
            ->get();
    }

    /**
     * The plans a student of this grade level may be put on this year: the
     * ones complete for it, the same ones the admission form offers. Empty
     * when the grade level has no complete plan, so it cannot be enrolled
     * until its fees are set up.
     *
     * @return list<int>
     */
    public function planIds(School $school, StudentYear $record): array
    {
        return $this->offer->gradeLevels($school, $record->schoolYear)[$record->grade_level_id]['planIds'] ?? [];
    }

    /**
     * The rows of the grade level's price list this year, with what each
     * costs on each plan.
     *
     * @return Collection<int, FeeScheduleItem>
     */
    public function rows(StudentYear $record): Collection
    {
        return FeeScheduleItem::query()
            ->whereHas('schedule', fn ($query) => $query
                ->where('school_year_id', $record->school_year_id)
                ->where('grade_level_id', $record->grade_level_id))
            ->with(['feeItem', 'feeItemOption', 'prices'])
            ->get()
            // A to Z by fee item, sizes in the order the school wrote them, as the price list reads.
            ->sortBy(fn (FeeScheduleItem $row) => [$row->feeItem->name, $row->feeItemOption?->position ?? 0])
            ->values();
    }

    /**
     * The things that come in sizes on one plan, each with the sizes that
     * have a price on it, in the school's order. A size with no price on the
     * plan is not one a student on it can be charged for.
     *
     * @param  Collection<int, FeeScheduleItem>  $rows
     * @return array<int, list<FeeScheduleItem>> by fee item id
     */
    public function sizes(Collection $rows, int $planId): array
    {
        $sizes = [];

        foreach ($rows as $row) {
            if ($row->fee_item_option_id !== null && $this->priceOn($row, $planId) !== null) {
                $sizes[$row->fee_item_id][] = $row;
            }
        }

        return $sizes;
    }

    /**
     * What one row costs on one plan, or null where it is not charged.
     */
    public function priceOn(FeeScheduleItem $row, int $planId): ?int
    {
        return $row->prices->firstWhere('payment_plan_id', $planId)?->price_centavos;
    }
}
