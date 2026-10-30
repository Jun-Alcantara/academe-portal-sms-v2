<?php

namespace App\Payments;

use App\Models\Payment;
use App\Models\PaymentLine;

/**
 * A payment as the screens show it: the cashier's, the student's page and
 * the payments list all read the same shape, so a payment reads the same
 * wherever it turns up.
 *
 * Amounts go out in centavos; the screens turn them into pesos.
 */
class PaymentRows
{
    /** What a list of payments needs loaded to be shown. */
    public const WITH = ['lines', 'student', 'recordedBy', 'voidedBy'];

    /**
     * @param  bool  $canVoid  whether the person looking may void payments
     * @return array<string, mixed>
     */
    public function row(Payment $payment, bool $canVoid): array
    {
        return [
            'id' => $payment->id,
            'orNumber' => $payment->or_number,
            'category' => $payment->category_name,
            'reference' => $payment->reference_number,
            'amount' => $payment->amount_centavos,
            'paidOn' => $payment->paid_on->format('M j, Y'),
            'student' => $payment->student->fullName(),
            'studentNumber' => $payment->student->student_number,
            'recordedBy' => $payment->recordedBy?->name ?? 'A former staff member',
            'recordedAt' => $payment->created_at->format('F j, Y \a\t g:i A'),
            'lines' => $payment->lines->map(fn (PaymentLine $line) => [
                'id' => $line->id,
                'label' => $line->label,
                'amount' => $line->amount_centavos,
            ])->values()->all(),
            'voided' => $payment->isVoided() ? [
                'by' => $payment->voidedBy?->name ?? 'A former staff member',
                'on' => $payment->voided_at->format('M j, Y'),
                'reason' => $payment->void_reason,
            ] : null,
            'voidUrl' => $canVoid && ! $payment->isVoided() ? route('school.payments.void', $payment) : null,
        ];
    }
}
