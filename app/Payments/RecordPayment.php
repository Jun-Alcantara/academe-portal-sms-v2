<?php

namespace App\Payments;

use App\Models\Payment;
use App\Models\PaymentCategory;
use App\Models\PaymentInstructionMethod;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentInstallment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Writes down money a family paid at the counter: the payment, which
 * installments it went to, and what each of them now has paid.
 *
 * Checked again here, with the student's installments locked, because the
 * screen's split is only a suggestion and two cashiers may be taking money
 * for the same student at once: every item is still owed and is the
 * student's, no item gets more than is left on it, and the items add up to
 * the total received. Nothing over what is owed is ever taken; there is no
 * credit balance.
 */
class RecordPayment
{
    public function __construct(private readonly OpenItems $items) {}

    /**
     * @param  PaymentCategory  $category  what it is counted under: Cash, or the method's category
     * @param  PaymentInstructionMethod|null  $method  the payment method it came through, null for cash
     * @param  array{or_number: string, reference_number: string|null, paid_on: string, amount: int}  $details
     * @param  list<array{installment_id: int, amount: int}>  $lines
     *
     * @throws ValidationException
     */
    public function record(
        School $school,
        Student $student,
        PaymentCategory $category,
        ?PaymentInstructionMethod $method,
        array $details,
        array $lines,
        User $staff,
    ): Payment {
        try {
            return DB::transaction(function () use ($school, $student, $category, $method, $details, $lines, $staff) {
                $open = $this->items->of($student, lock: true)->keyBy('id');
                $latest = $this->items->latestYearId($student);

                $this->check($open, $lines, $details['amount'], $latest);
                $this->refuseUsedOrNumber($school, $details['or_number']);

                $payment = $school->payments()->create([
                    'school_id' => $school->id,
                    'student_id' => $student->id,
                    'payment_category_id' => $category->id,
                    'category_name' => $category->name,
                    'payment_instruction_method_id' => $method?->id,
                    'method_name' => $method?->name,
                    'or_number' => $details['or_number'],
                    'reference_number' => $method === null ? null : $details['reference_number'],
                    'amount_centavos' => $details['amount'],
                    'paid_on' => $details['paid_on'],
                    'recorded_by' => $staff->id,
                ]);

                foreach ($lines as $line) {
                    /** @var StudentInstallment $item */
                    $item = $open[$line['installment_id']];

                    $payment->lines()->create([
                        'school_id' => $school->id,
                        'student_installment_id' => $item->id,
                        'label' => $this->items->label($item, $latest),
                        'amount_centavos' => $line['amount'],
                    ]);

                    $item->increment('paid_centavos', $line['amount']);
                }

                return $payment;
            });
        } catch (UniqueConstraintViolationException) {
            // Another cashier saved the same invoice no. a moment ago.
            throw ValidationException::withMessages(['or_number' => self::usedOrNumber($details['or_number'])]);
        }
    }

    /**
     * @param  Collection<int, StudentInstallment>  $open  the student's open items, by id
     * @param  list<array{installment_id: int, amount: int}>  $lines
     *
     * @throws ValidationException
     */
    private function check(Collection $open, array $lines, int $amount, ?int $latest): void
    {
        $errors = [];

        foreach ($lines as $index => $line) {
            $item = $open->get($line['installment_id']);

            if ($item === null) {
                throw ValidationException::withMessages([
                    'lines' => 'Something on this payment has been paid already, or is not this student\'s. Reload the page and try again.',
                ]);
            }

            $left = $item->amount_centavos - $item->paid_centavos;

            if ($line['amount'] > $left) {
                $errors["lines.{$index}.amount"] = 'Only '.Peso::format($left).' is left on '.$this->items->label($item, $latest).'.';
            }
        }

        $total = array_sum(array_column($lines, 'amount'));
        $owed = $open->sum(fn (StudentInstallment $item) => $item->amount_centavos - $item->paid_centavos);

        if ($amount > $owed) {
            $errors['amount'] = 'The student owes '.Peso::format($owed).' in all, so a payment of '.Peso::format($amount).' is too much.';
        } elseif ($total !== $amount) {
            $errors['amount'] = 'The items add up to '.Peso::format($total).', but the total received is '.Peso::format($amount).'.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Voided payments count: a cancelled invoice's number is never given out
     * again. Told apart the way a person reads them, case and spacing aside.
     *
     * @throws ValidationException
     */
    private function refuseUsedOrNumber(School $school, string $orNumber): void
    {
        $used = $school->payments()
            ->whereRaw('LOWER(or_number) = ?', [mb_strtolower(trim($orNumber))])
            ->exists();

        if ($used) {
            throw ValidationException::withMessages(['or_number' => self::usedOrNumber($orNumber)]);
        }
    }

    private static function usedOrNumber(string $orNumber): string
    {
        return "Invoice no. {$orNumber} has already been used. Check the number on the invoice.";
    }
}
