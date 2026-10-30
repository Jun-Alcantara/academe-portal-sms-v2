<?php

namespace App\Http\Requests\School\Payments;

use App\Models\PaymentCategory;
use App\Models\PaymentInstructionMethod;
use App\Models\School;
use App\Tenancy\CurrentSchool;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordPaymentRequest extends FormRequest
{
    /** What Paid by sends for cash, which needs no payment method. */
    public const CASH = 'cash';

    /** @var Collection<int, PaymentInstructionMethod>|null */
    private ?Collection $methods = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * A payment at the counter: how it came (Cash, or one of the school's
     * payment methods), the invoice no., the reference for anything but cash,
     * the day it was paid (today or earlier), the total received, and the
     * items it goes to.
     *
     * Money is whole centavos, so an integer; MoneyInput turns pesos into
     * centavos before anything leaves the browser. Whether the items are
     * still owed and add up is checked by RecordPayment, with them locked.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'paid_by' => ['required', 'string', Rule::in([self::CASH, ...$this->methods()->modelKeys()])],
            'or_number' => ['required', 'string', 'max:50'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'amount' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.installment_id' => ['required', 'integer', 'distinct'],
            'lines.*.amount' => ['required', 'integer', 'min:1'],
        ];
    }

    /** Anything but cash needs its reference number. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $method = $this->method();

            if ($method !== null && trim((string) $this->input('reference_number')) === '') {
                $validator->errors()->add(
                    'reference_number',
                    "Type the reference number for {$method->name}: the transaction reference, or the check number.",
                );
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'paid_by.required' => 'Pick how the money came.',
            'paid_by.in' => 'Pick how the money came.',
            'or_number.required' => 'Type the invoice no. from the invoice you gave.',
            'paid_on.before_or_equal' => 'The payment date cannot be in the future.',
            'amount.required' => 'Type the total amount received.',
            'amount.min' => 'Type the total amount received.',
            'lines.required' => 'Tick at least one item to pay.',
            'lines.min' => 'Tick at least one item to pay.',
            'lines.*.amount.min' => 'Each ticked item needs an amount.',
        ];
    }

    /** The payment method the money came through, or null for cash. */
    public function method(): ?PaymentInstructionMethod
    {
        return $this->input('paid_by') === self::CASH ? null : $this->methods()->find($this->input('paid_by'));
    }

    /** What the payment is counted under: Cash, or its method's category. */
    public function category(): PaymentCategory
    {
        return $this->method()?->category
            ?? app(CurrentSchool::class)->getOrFail()->paymentCategories()->where('is_cash', true)->sole();
    }

    /**
     * @return array{or_number: string, reference_number: string|null, paid_on: string, amount: int}
     */
    public function details(): array
    {
        $reference = trim((string) $this->validated('reference_number'));

        return [
            'or_number' => trim($this->validated('or_number')),
            'reference_number' => $reference === '' ? null : $reference,
            'paid_on' => $this->validated('paid_on'),
            'amount' => (int) $this->validated('amount'),
        ];
    }

    /**
     * @return list<array{installment_id: int, amount: int}>
     */
    public function lines(): array
    {
        return array_map(
            fn (array $line) => ['installment_id' => (int) $line['installment_id'], 'amount' => (int) $line['amount']],
            array_values($this->validated('lines')),
        );
    }

    /**
     * The school's payment methods the cashier may pick: every one on
     * Payment Settings with a category, whichever way the school takes
     * payment online.
     *
     * @return Collection<int, PaymentInstructionMethod>
     */
    public static function methodsOf(School $school): Collection
    {
        return $school->paymentInstructionMethods()->whereNotNull('payment_category_id')->with('category')->get();
    }

    /** @return Collection<int, PaymentInstructionMethod> */
    private function methods(): Collection
    {
        return $this->methods ??= self::methodsOf(app(CurrentSchool::class)->getOrFail());
    }
}
