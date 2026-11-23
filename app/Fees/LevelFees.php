<?php

namespace App\Fees;

use App\Enums\SchoolYearStatus;
use App\Models\LevelFeeSchedule;
use App\Models\LevelFeeScheduleItem;
use App\Models\School;
use App\Models\SchoolYear;

/**
 * Keeps every grade level's price list in step with its education level's.
 *
 * A school sets "all of Elementary pays Tuition, ₱20,000" once. Each
 * grade level in Elementary still has a list of its own, because that is
 * what enrollment, admission and payments read, so the education level's
 * rows are written into each of those lists: the same row, the same
 * paid-on-enrollment tick, the same price on every plan, and a blank
 * where the education level has a blank.
 *
 * A grade level may carry extra rows of its own on top. The ones that
 * came from its education level are not changed on the grade level; the
 * saver refuses them there.
 *
 * Archived grade levels are left alone, the same as everywhere else in
 * fee setup.
 */
class LevelFees
{
    public function __construct(private readonly ScheduleRows $rows) {}

    /**
     * The rows on an education level's list in one year, as row keys.
     *
     * @return array<string, true>
     */
    public function keysFor(SchoolYear $schoolYear, int $levelCategoryId): array
    {
        $keys = [];

        $schedule = LevelFeeSchedule::query()
            ->where('school_year_id', $schoolYear->id)
            ->where('level_category_id', $levelCategoryId)
            ->with('items')
            ->first();

        foreach ($schedule?->items ?? [] as $item) {
            /* @var LevelFeeScheduleItem $item */
            $keys[$this->rows->key($item->fee_item_id, $item->fee_item_option_id)] = true;
        }

        return $keys;
    }

    /**
     * Write one education level row into every grade level under it, or
     * take it off every one of them when $item is null.
     */
    public function applyRow(
        School $school,
        SchoolYear $schoolYear,
        int $levelCategoryId,
        int $feeItemId,
        ?int $feeItemOptionId,
        ?LevelFeeScheduleItem $item,
    ): void {
        $where = ['fee_item_id' => $feeItemId, 'fee_item_option_id' => $feeItemOptionId];

        $gradeLevelIds = $school->gradeLevels()->inUse()
            ->where('level_category_id', $levelCategoryId)
            ->pluck('grade_levels.id');

        foreach ($gradeLevelIds as $gradeLevelId) {
            if ($item === null) {
                $schoolYear->feeSchedules()->where('grade_level_id', $gradeLevelId)->first()
                    ?->items()->where($where)->delete();

                continue;
            }

            $schedule = $schoolYear->feeSchedules()->firstOrCreate(
                ['grade_level_id' => $gradeLevelId],
                ['school_id' => $school->id],
            );

            $row = $schedule->items()->updateOrCreate($where, [
                'school_id' => $school->id,
                'paid_upon_enrollment' => $item->paid_upon_enrollment,
            ]);

            $prices = $item->prices()->pluck('price_centavos', 'payment_plan_id');

            // A blank on the education level is a blank here too.
            $row->prices()->whereNotIn('payment_plan_id', $prices->keys())->delete();

            foreach ($prices as $planId => $centavos) {
                $row->prices()->updateOrCreate(
                    ['payment_plan_id' => $planId],
                    ['school_id' => $school->id, 'price_centavos' => $centavos],
                );
            }
        }
    }

    /**
     * Every education level's list, written again into every grade level
     * under it. For after grade levels are added or moved between
     * education levels, so a new Grade 7 starts with what all of High
     * School pays.
     *
     * Closed years are left as they were.
     */
    public function syncSchool(School $school): void
    {
        $schedules = LevelFeeSchedule::query()
            ->where('school_id', $school->id)
            ->whereHas('items')
            ->with('items')
            ->get();

        foreach ($schedules as $schedule) {
            /* @var LevelFeeSchedule $schedule */
            $schoolYear = $school->schoolYears()
                ->whereKey($schedule->school_year_id)
                ->where('status', '!=', SchoolYearStatus::Closed)
                ->first();

            if ($schoolYear === null) {
                continue;
            }

            foreach ($schedule->items as $item) {
                /* @var LevelFeeScheduleItem $item */
                $this->applyRow(
                    $school,
                    $schoolYear,
                    $schedule->level_category_id,
                    $item->fee_item_id,
                    $item->fee_item_option_id,
                    $item,
                );
            }
        }
    }
}
