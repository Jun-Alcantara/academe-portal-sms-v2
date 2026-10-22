<?php

namespace App\Fees;

use App\Models\FeeSchedule;
use App\Models\FeeScheduleItem;
use App\Models\School;
use App\Models\SchoolYear;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Writes what the screen changed about one school year's price lists.
 *
 * Three different changes arrive together, and they are counted apart
 * because they mean different things to a school: a thing added to a
 * grade level's list, a thing taken off it, and a price moved.
 *
 * Only what changed. A year's price lists run to hundreds of numbers
 * across a dozen grade levels and the screen holds all of them at once.
 * Sending the lot back would rewrite rows nobody has looked at, and the
 * Save button could not honestly say what it was about to do.
 *
 * A BLANK PRICE IS A PRICE DELETED, not a zero. It means this grade level
 * is not charged for that thing on that plan; the thing stays on its
 * list. Zero means charged, and charged nothing.
 *
 * All of it or none of it: one refused price must not leave half a grade
 * level written.
 */
class SaveScheduleOfFees
{
    public function __construct(private readonly ScheduleRows $rows) {}

    /**
     * @param  list<array{
     *     grade_level_id: int,
     *     fee_item_id: int,
     *     fee_item_option_id: int|null,
     *     remove: bool,
     *     paid_upon_enrollment?: bool|null,
     *     prices: array<int|string, int|null>,
     * }>  $rows
     * @return array{added: int, removed: int, priced: int, cleared: int, marked: int} what the school can be told it did
     */
    public function save(School $school, SchoolYear $schoolYear, array $rows): array
    {
        $allowed = $this->rows->allowedKeys($school);
        $levels = $school->gradeLevels()->inUse()->pluck('id')->flip();
        $plans = $school->paymentPlans()->inUse()->pluck('id')->flip();

        return DB::transaction(function () use ($school, $schoolYear, $rows, $allowed, $levels, $plans) {
            $counts = ['added' => 0, 'removed' => 0, 'priced' => 0, 'cleared' => 0, 'marked' => 0];
            $schedules = [];

            foreach ($rows as $row) {
                $key = $this->rows->key($row['fee_item_id'], $row['fee_item_option_id']);

                /*
                 * Ids are checked against what this school actually has,
                 * so one belonging to somebody else is passed over rather
                 * than written into their year. The screen cannot produce
                 * those, so this is about a request sent by hand.
                 */
                if (! isset($allowed[$key]) || ! $levels->has($row['grade_level_id'])) {
                    continue;
                }

                $schedule = $schedules[$row['grade_level_id']] ??= $this->scheduleFor(
                    $school,
                    $schoolYear,
                    $row['grade_level_id'],
                );

                if ($row['remove']) {
                    $counts['removed'] += $this->remove($schedule, $row);

                    continue;
                }

                $item = $this->join($school, $schedule, $row, $counts);
                $counts['marked'] += $this->markUpfront($item, $row['paid_upon_enrollment'] ?? null);
                $this->writePrices($school, $item, $row['prices'], $plans, $counts);
            }

            return $counts;
        });
    }

    /**
     * The grade level's price list, made the first time it is used.
     *
     * Nothing creates these up front. A school year starts with no price
     * lists at all, and a grade level that has one is one somebody has
     * been through.
     */
    private function scheduleFor(School $school, SchoolYear $schoolYear, int $gradeLevelId): FeeSchedule
    {
        return $schoolYear->feeSchedules()->firstOrCreate(
            ['grade_level_id' => $gradeLevelId],
            ['school_id' => $school->id],
        );
    }

    /**
     * Put the thing on this grade level's list, if it is not already.
     *
     * @param  array<string, mixed>  $row
     * @param  array<string, int>  $counts
     */
    private function join(School $school, FeeSchedule $schedule, array $row, array &$counts): FeeScheduleItem
    {
        $where = [
            'fee_item_id' => $row['fee_item_id'],
            'fee_item_option_id' => $row['fee_item_option_id'],
        ];

        $existing = $schedule->items()->where($where)->first();

        if ($existing !== null) {
            return $existing;
        }

        $counts['added']++;

        // Spread unless the screen says otherwise, written out so the model
        // knows it rather than reading null until it is next loaded.
        return $schedule->items()->create($where + ['school_id' => $school->id, 'paid_upon_enrollment' => false]);
    }

    /**
     * Whether this grade level takes it in full at enrollment. Left alone
     * when the screen did not say: a row sent only for a price keeps
     * whatever it already had.
     *
     * @return int 1 if the mark changed, 0 otherwise
     */
    private function markUpfront(FeeScheduleItem $item, ?bool $paidUponEnrollment): int
    {
        if ($paidUponEnrollment === null || $item->paid_upon_enrollment === $paidUponEnrollment) {
            return 0;
        }

        $item->update(['paid_upon_enrollment' => $paidUponEnrollment]);

        return 1;
    }

    /**
     * Take it off this grade level's list, and its prices with it.
     *
     * @param  array<string, mixed>  $row
     * @return int 1 if something was there to remove, 0 otherwise
     */
    private function remove(FeeSchedule $schedule, array $row): int
    {
        $item = $schedule->items()->where([
            'fee_item_id' => $row['fee_item_id'],
            'fee_item_option_id' => $row['fee_item_option_id'],
        ])->first();

        if ($item === null) {
            return 0;
        }

        // The prices go with it through the cascade; this is the school
        // saying this grade level does not pay for it at all.
        $item->delete();

        return 1;
    }

    /**
     * Writing is counted apart from clearing. Taking a price away means
     * this grade level stops being charged for that thing on that plan,
     * which is worth saying out loud rather than folding into a total.
     *
     * @param  array<int|string, int|null>  $prices  Payment plan id to centavos, or null to clear.
     * @param  Collection<int, int>  $plans
     * @param  array<string, int>  $counts
     */
    private function writePrices(
        School $school,
        FeeScheduleItem $item,
        array $prices,
        Collection $plans,
        array &$counts,
    ): void {
        foreach ($prices as $planId => $centavos) {
            if (! $plans->has((int) $planId)) {
                continue;
            }

            $where = ['payment_plan_id' => (int) $planId];

            if ($centavos === null) {
                $counts['cleared'] += $item->prices()->where($where)->delete();

                continue;
            }

            $item->prices()->updateOrCreate($where, [
                'school_id' => $school->id,
                'price_centavos' => $centavos,
            ]);

            $counts['priced']++;
        }
    }
}
