<?php

namespace App\Fees;

use App\Enrollment\EnrollmentChoices;
use App\Enums\StudentStatus;
use App\Models\BulkCharge;
use App\Models\FeeItem;
use App\Models\FeeItemOption;
use App\Models\StudentCharge;
use App\Models\StudentInstallment;
use App\Models\StudentYear;
use App\Models\User;
use App\Payments\Peso;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Charges added to a student during the year, on top of what enrollment
 * wrote: a second uniform, a lost ID, a share of a field trip (SV-045).
 *
 * Each is a charge of the student's school year with one installment of its
 * own, due on the date staff picked, after the plan's payments in the
 * year's order. Discounts never reach it: the amount staff charge is what
 * is owed, and they lower it themselves, with a reason.
 *
 * Only for a student Enrolled in a school year that has not closed: a
 * closed year's charges are locked.
 */
class ExtraCharges
{
    public const ERROR_KEY = 'charge';

    public function __construct(private readonly EnrollmentChoices $choices) {}

    /**
     * What the fee setup says this costs the student, or null when it says
     * nothing: a size's own price, or for anything without sizes, the
     * price on the student's plan in their grade level's price list. Times
     * the quantity.
     */
    public function suggestedPrice(StudentYear $record, FeeItem $item, ?FeeItemOption $option, int $quantity): ?int
    {
        $each = $option !== null ? $option->price_centavos : ($this->listPrices($record)[$item->id] ?? null);

        return $each === null ? null : $each * $quantity;
    }

    /**
     * What each fee item without sizes costs on the student's plan in their
     * grade level's price list this year, by fee item id. Items not on the
     * list, or not priced on the plan, are left out.
     *
     * @return array<int, int>
     */
    public function listPrices(StudentYear $record): array
    {
        if ($record->payment_plan_id === null) {
            return [];
        }

        $prices = [];

        foreach ($this->choices->rows($record) as $row) {
            $price = $row->fee_item_option_id === null ? $this->choices->priceOn($row, $record->payment_plan_id) : null;

            if ($price !== null) {
                $prices[$row->fee_item_id] = $price;
            }
        }

        return $prices;
    }

    /**
     * Adds a charge to one student.
     *
     * @param  array{quantity: int, amount: int, reason: string|null, due_on: string}  $details
     *
     * @throws ValidationException when the student is not enrolled, or the year has closed
     */
    public function add(StudentYear $record, FeeItem $item, ?FeeItemOption $option, array $details, User $staff): StudentCharge
    {
        return DB::transaction(function () use ($record, $item, $option, $details, $staff) {
            $record = StudentYear::query()->whereKey($record->id)->lockForUpdate()->firstOrFail();
            $this->refuseUnlessOpen($record);

            // Worked out again here rather than taken from the screen, so the reason rule can't be talked round.
            $original = $this->suggestedPrice($record, $item, $option, $details['quantity']);

            if ($original !== null && $original !== $details['amount'] && trim((string) $details['reason']) === '') {
                throw ValidationException::withMessages([
                    'reason' => 'Say why the amount differs from the usual '.Peso::format($original).'.',
                ]);
            }

            return $this->write($record, $item, $option, [...$details, 'original' => $original], $staff);
        });
    }

    /**
     * The charge and its one installment, for a record already locked and
     * checked by the caller.
     *
     * @param  array{quantity: int, amount: int, reason: string|null, due_on: string, original: int|null}  $details
     */
    public function write(
        StudentYear $record,
        FeeItem $item,
        ?FeeItemOption $option,
        array $details,
        User $staff,
        ?BulkCharge $bulk = null,
    ): StudentCharge {
        $charge = $record->charges()->create([
            'school_id' => $record->school_id,
            'fee_item_id' => $item->id,
            // A bulk charge's own copies, so a size deleted since still reads as it was charged.
            'fee_item_option_id' => $bulk === null ? $option?->id : $bulk->fee_item_option_id,
            'name' => $bulk?->name ?? $item->name,
            'option_name' => $bulk === null ? $option?->name : $bulk->option_name,
            'price_centavos' => $details['amount'],
            'paid_upon_enrollment' => false,
            'is_extra' => true,
            'quantity' => $details['quantity'],
            'original_price_centavos' => $details['original'],
            // Only kept when there is a difference to explain.
            'price_reason' => $details['original'] !== null && $details['original'] !== $details['amount']
                ? trim((string) $details['reason'])
                : null,
            'bulk_charge_id' => $bulk?->id,
            'added_by' => $staff->id,
        ]);

        $charge->installments()->create([
            'school_id' => $record->school_id,
            'plan_payment_id' => null,
            'name' => StudentInstallment::EXTRA_NAME,
            'due_on' => $details['due_on'],
            'position' => StudentInstallment::EXTRA_POSITION,
            'amount_centavos' => $details['amount'],
        ]);

        return $charge;
    }

    /**
     * Takes back a charge added by mistake. It stays on the student's
     * record, marked removed with who did it and why, and is no longer owed.
     *
     * Refused once anything has been paid towards it: void that payment
     * first, the same rule as cancelling an enrollment.
     *
     * @throws ValidationException
     */
    public function remove(StudentCharge $charge, string $reason, User $staff): StudentCharge
    {
        return DB::transaction(function () use ($charge, $reason, $staff) {
            $charge = StudentCharge::query()->whereKey($charge->id)->lockForUpdate()->firstOrFail();
            $installments = $charge->installments()->lockForUpdate()->get();
            $year = $charge->studentYear()->with('schoolYear')->firstOrFail()->schoolYear;

            $refusal = match (true) {
                ! $charge->is_extra => "{$charge->label()} came with the enrollment, so it is not removed here.",
                $charge->isRemoved() => "{$charge->label()} has already been removed.",
                ! $year->allowsChanges() => "{$year->name} has closed, so its charges can no longer change.",
                $installments->sum('paid_centavos') > 0 => "{$charge->label()} has been paid towards. Void that payment first, then remove the charge.",
                default => null,
            };

            if ($refusal !== null) {
                throw ValidationException::withMessages([self::ERROR_KEY => $refusal]);
            }

            $installments->each(fn (StudentInstallment $installment) => $installment->update(['amount_centavos' => 0]));

            $charge->update([
                'removed_at' => now(),
                'removed_by' => $staff->id,
                'removal_reason' => trim($reason),
            ]);

            return $charge;
        });
    }

    /**
     * @throws ValidationException
     */
    public function refuseUnlessOpen(StudentYear $record): void
    {
        $record->loadMissing(['student', 'schoolYear']);

        if (! $record->schoolYear->allowsChanges()) {
            throw ValidationException::withMessages([
                self::ERROR_KEY => "{$record->schoolYear->name} has closed, so it takes no new charges.",
            ]);
        }

        if ($record->status !== StudentStatus::Enrolled) {
            throw ValidationException::withMessages([
                self::ERROR_KEY => "{$record->student->fullName()} is not enrolled for {$record->schoolYear->name}, so nothing can be charged to them for it.",
            ]);
        }
    }
}
