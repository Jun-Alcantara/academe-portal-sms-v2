<?php

namespace App\Http\Requests\School\Payments;

use App\Models\FeeItem;
use App\Models\FeeItemOption;
use App\Models\Student;
use App\Models\StudentYear;
use App\Tenancy\CurrentSchool;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Adding a charge to one student: which of their school years, the fee
 * item and its size, how many, the amount, why it differs from the usual
 * price, and when it is due (today or later).
 *
 * Money is whole centavos, so an integer; MoneyInput turns pesos into
 * centavos before anything leaves the browser. Whether the student is
 * enrolled, the year still open, and a reason given where the amount
 * differs is checked by ExtraCharges, with the record locked.
 */
class StoreExtraChargeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $schoolId = app(CurrentSchool::class)->id();

        return [
            'student_year_id' => ['required', 'integer', Rule::exists('student_years', 'id')->where('student_id', $this->student()->id)],
            'fee_item_id' => ['required', 'integer', Rule::exists('fee_items', 'id')->where('school_id', $schoolId)->whereNull('hidden_at')],
            'fee_item_option_id' => ['nullable', 'integer', Rule::exists('fee_item_options', 'id')->where('fee_item_id', (int) $this->input('fee_item_id'))],
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
            'amount' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'reason' => ['nullable', 'string', 'max:255'],
            'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }

    /** An item that comes in sizes needs one picked. */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('fee_item_id') || $this->filled('fee_item_option_id')) {
                return;
            }

            $item = $this->item();

            if ($item->options()->exists()) {
                $validator->errors()->add('fee_item_option_id', "Pick the size of {$item->name}.");
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_year_id.required' => 'Pick the school year to charge.',
            'student_year_id.exists' => 'Pick one of the student\'s school years.',
            'fee_item_id.required' => 'Pick what the student is being charged for.',
            'fee_item_id.exists' => 'Pick a fee item from your school\'s list.',
            'fee_item_option_id.exists' => 'Pick one of this fee item\'s sizes.',
            'quantity.min' => 'The quantity is at least 1.',
            'quantity.max' => 'The quantity is at most 99.',
            'amount.required' => 'Type the amount to charge.',
            'amount.min' => 'Type the amount to charge.',
            'due_on.required' => 'Pick the due date.',
            'due_on.after_or_equal' => 'The due date cannot be before today.',
        ];
    }

    /** The student's yearly record being charged. */
    public function record(): StudentYear
    {
        return StudentYear::query()->findOrFail($this->validated('student_year_id'));
    }

    public function item(): FeeItem
    {
        return FeeItem::query()->findOrFail($this->input('fee_item_id'));
    }

    public function option(): ?FeeItemOption
    {
        $id = $this->validated('fee_item_option_id');

        return $id === null ? null : FeeItemOption::query()->findOrFail($id);
    }

    /**
     * @return array{quantity: int, amount: int, reason: string|null, due_on: string}
     */
    public function details(): array
    {
        $reason = trim((string) $this->validated('reason'));

        return [
            'quantity' => (int) $this->validated('quantity'),
            'amount' => (int) $this->validated('amount'),
            'reason' => $reason === '' ? null : $reason,
            'due_on' => $this->validated('due_on'),
        ];
    }

    private function student(): Student
    {
        return $this->route('student');
    }
}
