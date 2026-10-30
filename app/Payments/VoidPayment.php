<?php

namespace App\Payments;

use App\Models\Payment;
use App\Models\PaymentLine;
use App\Models\StudentInstallment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Cancels a payment recorded by mistake: what it paid is owed again, and
 * the payment stays, marked with who voided it, when and why. Its invoice
 * no. stays taken.
 *
 * No second approval: the permission to void is the approval.
 */
class VoidPayment
{
    public const ERROR_KEY = 'reason';

    /**
     * @throws ValidationException when it was voided already
     */
    public function void(Payment $payment, string $reason, User $staff): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $staff) {
            $payment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();

            if ($payment->isVoided()) {
                throw ValidationException::withMessages([
                    self::ERROR_KEY => "Invoice no. {$payment->or_number} has already been voided.",
                ]);
            }

            $lines = $payment->lines()->whereNotNull('student_installment_id')->get();
            $installments = StudentInstallment::query()
                ->whereKey($lines->pluck('student_installment_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines->each(function (PaymentLine $line) use ($installments) {
                $installment = $installments->get($line->student_installment_id);
                $installment?->update(['paid_centavos' => max(0, $installment->paid_centavos - $line->amount_centavos)]);
            });

            $payment->update([
                'voided_at' => now(),
                'voided_by' => $staff->id,
                'void_reason' => trim($reason),
            ]);

            return $payment;
        });
    }
}
