<?php

namespace App\Fees;

use App\Models\FeeSchedule;
use App\Models\FeeScheduleItem;
use App\Models\FeeSchedulePrice;
use App\Models\LevelFeeSchedule;
use App\Models\LevelFeeScheduleItem;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Fills a school year's price lists from the year before it, unchanged.
 *
 * Both halves are copied: what each grade level pays for, and what each
 * of those costs. Building the lists again from nothing every June is a
 * great deal of work to arrive at mostly last year's answer.
 *
 * Pressed by the school, never happening on its own, and the prices land
 * exactly as they were. What the school charges more for this year is for
 * the school to say. A figure that raised itself would be a figure
 * nobody decided.
 *
 * It replaces whatever is there. Half-copying (filling only the gaps)
 * would leave a year that is part last year's and part this year's with
 * no way to tell which is which. The same rule as the due dates.
 *
 * A row whose fee item or payment plan has since been hidden is left
 * behind. It would be a price for something the school no longer offers,
 * and no screen would ever show it to be corrected.
 */
class CopyPricesFromPreviousYear
{
    public function __construct(private readonly ScheduleRows $rows) {}

    /**
     * The year before this one: the latest year that started before it did.
     * Status is deliberately not consulted, because a closed year is exactly the
     * one worth copying from.
     */
    public function previousYear(School $school, SchoolYear $schoolYear): ?SchoolYear
    {
        return $school->schoolYears()
            ->where('id', '!=', $schoolYear->id)
            ->where('starts_on', '<', $schoolYear->starts_on)
            ->orderByDesc('starts_on')
            ->first();
    }

    /**
     * Whether there is anything to copy. A school's first year has no year
     * before it, and a year before it with nothing on its lists has
     * nothing to give.
     */
    public function isAvailable(School $school, SchoolYear $schoolYear): bool
    {
        $previous = $this->previousYear($school, $schoolYear);

        return $previous !== null && $this->listsOf($previous)->whereHas('items')->exists();
    }

    /**
     * A year's price lists for the grade levels still in use. An archived
     * level is neither copied from nor cleared, so its list stays exactly
     * as it was in both years.
     *
     * @return HasMany<FeeSchedule, SchoolYear>
     */
    private function listsOf(SchoolYear $schoolYear): HasMany
    {
        return $schoolYear->feeSchedules()
            ->whereHas('gradeLevel', fn (Builder $level) => $level->inUse());
    }

    /**
     * @return int how many things were put on a grade level's list
     */
    public function copy(School $school, SchoolYear $schoolYear): int
    {
        $previous = $this->previousYear($school, $schoolYear);

        if ($previous === null) {
            return 0;
        }

        $allowed = $this->rows->allowedKeys($school);
        $plans = $school->paymentPlans()->inUse()->pluck('id')->flip();

        return DB::transaction(function () use ($school, $schoolYear, $previous, $allowed, $plans) {
            $copied = 0;

            /*
             * Clear this year first, so what lands is last year exactly. A
             * row this year has that last year did not would otherwise
             * survive the copy, on a screen that has just said it
             * replaces whatever is here. Prices go with their rows.
             */
            FeeScheduleItem::query()
                ->whereIn('fee_schedule_id', $this->listsOf($schoolYear)->select('id'))
                ->delete();

            foreach ($this->listsOf($previous)->with('items.prices')->get() as $source) {
                /* @var FeeSchedule $source */
                $into = $schoolYear->feeSchedules()->firstOrCreate(
                    ['grade_level_id' => $source->grade_level_id],
                    ['school_id' => $school->id],
                );

                foreach ($source->items as $item) {
                    /* @var FeeScheduleItem $item */
                    if (! isset($allowed[$this->rows->key($item->fee_item_id, $item->fee_item_option_id)])) {
                        continue;
                    }

                    $copy = $into->items()->updateOrCreate(
                        [
                            'fee_item_id' => $item->fee_item_id,
                            'fee_item_option_id' => $item->fee_item_option_id,
                        ],
                        [
                            'school_id' => $school->id,
                            'paid_upon_enrollment' => $item->paid_upon_enrollment,
                        ],
                    );

                    foreach ($item->prices as $price) {
                        /* @var FeeSchedulePrice $price */
                        if (! $plans->has($price->payment_plan_id)) {
                            continue;
                        }

                        $copy->prices()->updateOrCreate(
                            ['payment_plan_id' => $price->payment_plan_id],
                            ['school_id' => $school->id, 'price_centavos' => $price->price_centavos],
                        );
                    }

                    $copied++;
                }
            }

            $this->copyEducationLevels($school, $schoolYear, $previous, $allowed, $plans);

            return $copied;
        });
    }

    /**
     * Each education level's own list comes across too, replacing this
     * year's, so it goes on matching the grade level lists just copied.
     * Only education levels still in use.
     *
     * @param  array<string, true>  $allowed
     * @param  Collection<int, int>  $plans
     */
    private function copyEducationLevels(School $school, SchoolYear $schoolYear, SchoolYear $previous, array $allowed, Collection $plans): void
    {
        $inUse = fn (Builder $category) => $category->inUse();

        LevelFeeScheduleItem::query()
            ->whereIn('level_fee_schedule_id', $schoolYear->levelFeeSchedules()->whereHas('levelCategory', $inUse)->select('id'))
            ->delete();

        foreach ($previous->levelFeeSchedules()->whereHas('levelCategory', $inUse)->with('items.prices')->get() as $source) {
            /* @var LevelFeeSchedule $source */
            $into = $schoolYear->levelFeeSchedules()->firstOrCreate(
                ['level_category_id' => $source->level_category_id],
                ['school_id' => $school->id],
            );

            foreach ($source->items as $item) {
                /* @var LevelFeeScheduleItem $item */
                if (! isset($allowed[$this->rows->key($item->fee_item_id, $item->fee_item_option_id)])) {
                    continue;
                }

                $copy = $into->items()->create([
                    'school_id' => $school->id,
                    'fee_item_id' => $item->fee_item_id,
                    'fee_item_option_id' => $item->fee_item_option_id,
                    'paid_upon_enrollment' => $item->paid_upon_enrollment,
                ]);

                foreach ($item->prices as $price) {
                    if ($plans->has($price->payment_plan_id)) {
                        $copy->prices()->create([
                            'school_id' => $school->id,
                            'payment_plan_id' => $price->payment_plan_id,
                            'price_centavos' => $price->price_centavos,
                        ]);
                    }
                }
            }
        }
    }
}
