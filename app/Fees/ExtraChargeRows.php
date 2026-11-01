<?php

namespace App\Fees;

use App\Models\Payment;
use App\Models\PaymentLine;
use App\Models\StudentCharge;
use App\Models\StudentInstallment;
use App\Payments\PaymentRows;
use Illuminate\Support\Collection;

/**
 * An extra charge as the screens show it: Single student charge lists them
 * to manage, and the student's page lists each year's. The same shape on
 * both, so a charge reads the same wherever it turns up.
 *
 * Amounts go out in centavos; the screens turn them into pesos.
 */
class ExtraChargeRows
{
    /** What a list of extra charges needs loaded to be shown. */
    public const WITH = ['studentYear.schoolYear', 'installments', 'addedBy', 'removedBy', 'bulkCharge'];

    public function __construct(private readonly PaymentRows $payments) {}

    /**
     * Managed, each row also carries where to remove it and the standing
     * payments that went towards it, which have to be voided first. Just
     * shown, as on the student's page, it carries neither.
     *
     * @param  Collection<int, StudentCharge>  $charges  extra charges, loaded with WITH
     * @param  bool  $manage  whether the person looking may remove charges here
     * @param  bool  $canVoid  whether the person looking may void payments
     * @return list<array<string, mixed>>
     */
    public function rows(Collection $charges, bool $manage = false, bool $canVoid = false): array
    {
        $payments = $manage ? $this->paymentsTowards($charges) : collect();

        return $charges
            ->map(fn (StudentCharge $charge) => $this->row($charge, $manage, $canVoid, $payments))
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, Payment>  $payments
     * @return array<string, mixed>
     */
    private function row(StudentCharge $charge, bool $manage, bool $canVoid, Collection $payments): array
    {
        $year = $charge->studentYear->schoolYear;
        $installmentIds = $charge->installments->map(fn (StudentInstallment $installment) => (int) $installment->id)->all();
        $differs = $charge->original_price_centavos !== null && $charge->original_price_centavos !== $charge->price_centavos;

        return [
            'id' => $charge->id,
            'label' => $charge->label(),
            'schoolYear' => $year->name,
            'amount' => $charge->price_centavos,
            'original' => $differs ? $charge->original_price_centavos : null,
            'reason' => $differs ? $charge->price_reason : null,
            'dueOn' => $charge->installments->first()?->due_on->format('M j, Y') ?? '',
            'paid' => $charge->installments->sum('paid_centavos'),
            'addedBy' => $charge->addedBy?->name ?? 'A former staff member',
            'addedOn' => $charge->created_at->format('M j, Y'),
            'bulkCharge' => $charge->bulkCharge?->label(),
            'removed' => $charge->isRemoved() ? [
                'by' => $charge->removedBy?->name ?? 'A former staff member',
                'on' => $charge->removed_at->format('M j, Y'),
                'reason' => $charge->removal_reason,
            ] : null,
            'removeUrl' => $manage && ! $charge->isRemoved() && $year->allowsChanges()
                ? route('school.payments.charges.remove', ['student' => $charge->studentYear->student_id, 'charge' => $charge])
                : null,
            'payments' => $payments
                ->filter(fn (Payment $payment) => $payment->lines->contains(
                    fn (PaymentLine $line) => in_array((int) $line->student_installment_id, $installmentIds, true),
                ))
                ->map(fn (Payment $payment) => $this->payments->row($payment, $canVoid))
                ->values()
                ->all(),
        ];
    }

    /**
     * Every standing payment that put money on any of these charges, in one
     * query, newest first. Voided ones gave their money back already.
     *
     * @param  Collection<int, StudentCharge>  $charges
     * @return Collection<int, Payment>
     */
    private function paymentsTowards(Collection $charges): Collection
    {
        $installmentIds = $charges->flatMap(fn (StudentCharge $charge) => $charge->installments)
            ->map(fn (StudentInstallment $installment) => $installment->id)
            ->all();

        if ($installmentIds === []) {
            return collect();
        }

        return Payment::query()
            ->whereNull('voided_at')
            ->whereHas('lines', fn ($lines) => $lines->whereIn('student_installment_id', $installmentIds))
            ->with(PaymentRows::WITH)
            ->latest('paid_on')
            ->latest('id')
            ->get();
    }
}
