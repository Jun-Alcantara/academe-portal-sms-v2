<?php

namespace App\Fees;

use App\Enums\StudentStatus;
use App\Models\BulkCharge;
use App\Models\FeeItem;
use App\Models\FeeItemOption;
use App\Models\SchoolYear;
use App\Models\StudentYear;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * One charge given to many students at once: the whole school, some grade
 * levels, or some sections of one school year (SV-045).
 *
 * Staff see the students it will reach and untick anyone who should not pay,
 * so it charges exactly the students sent, and only those still enrolled in
 * the group when it is applied. Each gets an extra charge of their own
 * through ExtraCharges, so paying or removing one never touches the rest.
 *
 * Opened again later, it charges students who enrolled since. Nobody gets
 * the same bulk charge twice: a removed one still counts as had.
 */
class BulkCharges
{
    public const ERROR_KEY = 'students';

    public function __construct(private readonly ExtraCharges $charges) {}

    /**
     * The students of the year a bulk charge for this group would reach:
     * those Enrolled in it now.
     *
     * @param  list<int>  $ids  the grade levels or sections picked; ignored for the whole school
     * @return Builder<StudentYear>
     */
    public function reach(SchoolYear $year, string $type, array $ids): Builder
    {
        return StudentYear::query()
            ->where('school_year_id', $year->id)
            ->where('status', StudentStatus::Enrolled)
            ->when($type === BulkCharge::FOR_GRADE_LEVELS, fn (Builder $query) => $query->whereIn('grade_level_id', $ids))
            ->when($type === BulkCharge::FOR_SECTIONS, fn (Builder $query) => $query->whereIn('section_id', $ids));
    }

    /**
     * Saves the bulk charge and charges the students ticked.
     *
     * @param  array{amount: int, due_on: string, target_type: string, target_ids: list<int>}  $details
     * @param  list<int>  $studentYearIds
     *
     * @throws ValidationException
     */
    public function create(
        SchoolYear $year,
        FeeItem $item,
        ?FeeItemOption $option,
        array $details,
        array $studentYearIds,
        User $staff,
    ): BulkCharge {
        return DB::transaction(function () use ($year, $item, $option, $details, $studentYearIds, $staff) {
            $this->refuseClosed($year);

            $bulk = BulkCharge::create([
                'school_id' => $year->school_id,
                'school_year_id' => $year->id,
                'fee_item_id' => $item->id,
                'fee_item_option_id' => $option?->id,
                'name' => $item->name,
                'option_name' => $option?->name,
                'amount_centavos' => $details['amount'],
                'due_on' => $details['due_on'],
                'target_type' => $details['target_type'],
                'target_ids' => $details['target_type'] === BulkCharge::FOR_SCHOOL ? [] : $details['target_ids'],
                'created_by' => $staff->id,
            ]);

            $bulk->setRelation('schoolYear', $year);
            $this->charge($bulk, $item, $studentYearIds, $staff);

            return $bulk;
        });
    }

    /**
     * Charges more students with a bulk charge already made: ones who
     * enrolled after it was applied, or were left out then.
     *
     * @param  list<int>  $studentYearIds
     *
     * @throws ValidationException
     */
    public function addStudents(BulkCharge $bulk, array $studentYearIds, User $staff): int
    {
        return DB::transaction(function () use ($bulk, $studentYearIds, $staff) {
            $bulk = BulkCharge::query()->whereKey($bulk->id)->lockForUpdate()->with('schoolYear')->firstOrFail();
            $this->refuseClosed($bulk->schoolYear);

            return $this->charge($bulk, FeeItem::query()->findOrFail($bulk->fee_item_id), $studentYearIds, $staff);
        });
    }

    /**
     * One charge for each student sent, refused as a whole if any of them
     * is no longer enrolled in the group, or has this bulk charge already:
     * the screen was out of date, and a partial charge would be harder to
     * check than none.
     *
     * @param  list<int>  $studentYearIds
     *
     * @throws ValidationException
     */
    private function charge(BulkCharge $bulk, FeeItem $item, array $studentYearIds, User $staff): int
    {
        $ids = array_values(array_unique($studentYearIds));

        $records = $this->reach($bulk->schoolYear, $bulk->target_type, $bulk->target_ids)
            ->whereKey($ids)
            ->whereDoesntHave('charges', fn (Builder $query) => $query->where('bulk_charge_id', $bulk->id))
            ->lockForUpdate()
            ->get();

        if ($ids === [] || $records->count() !== count($ids)) {
            throw ValidationException::withMessages([
                self::ERROR_KEY => $ids === []
                    ? 'Tick at least one student to charge.'
                    : 'Some of the ticked students are no longer enrolled in this group, or already have this charge. Reload the page and check the list again.',
            ]);
        }

        foreach ($records as $record) {
            $this->charges->write($record, $item, null, [
                'quantity' => 1,
                'amount' => $bulk->amount_centavos,
                'reason' => null,
                'due_on' => $bulk->due_on->toDateString(),
                'original' => null,
            ], $staff, $bulk);
        }

        return $records->count();
    }

    /**
     * @throws ValidationException
     */
    private function refuseClosed(SchoolYear $year): void
    {
        if (! $year->allowsChanges()) {
            throw ValidationException::withMessages([
                ExtraCharges::ERROR_KEY => "{$year->name} has closed, so it takes no new charges.",
            ]);
        }
    }
}
