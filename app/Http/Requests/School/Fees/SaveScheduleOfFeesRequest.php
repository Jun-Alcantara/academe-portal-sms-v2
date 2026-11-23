<?php

namespace App\Http\Requests\School\Fees;

use Illuminate\Foundation\Http\FormRequest;

class SaveScheduleOfFeesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The rows the school changed, each saying which grade level's list it
     * is on, what it is, and what it now costs on each plan.
     *
     * Flat rather than nested by grade level, because that is what
     * changed: a handful of rows scattered across the year, not a grade
     * level rewritten. A nested shape would have to send whole grade
     * levels to carry one edited price.
     *
     * `remove` says the grade level no longer pays for this at all, which
     * is a different thing from every price on it being blank.
     *
     * `paid_upon_enrollment` says this grade level takes it in full at
     * enrollment rather than spread across the plan. Left off, the row
     * keeps whatever it had.
     *
     * A price is nullable on purpose: nothing there means this grade level
     * is not charged for that thing on that plan, which is a real answer
     * and not an unfinished one. Zero is a different answer: charged, and
     * the charge is nothing.
     *
     * Money is whole centavos, so an integer. A price with a decimal point
     * never leaves the browser: MoneyInput turns pesos into centavos
     * before anything is sent.
     *
     * Who the ids belong to is not checked here. Every one is looked up
     * through the school when it is written, which is the only check that
     * cannot be got around.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'school_year_id' => ['required', 'integer'],
            'rows' => ['present', 'array'],
            'rows.*.grade_level_id' => ['required', 'integer'],
            'rows.*.fee_item_id' => ['required', 'integer'],
            'rows.*.fee_item_option_id' => ['nullable', 'integer'],
            'rows.*.remove' => ['boolean'],
            'rows.*.paid_upon_enrollment' => ['nullable', 'boolean'],
            'rows.*.prices' => ['present', 'array'],
            'rows.*.prices.*' => ['nullable', 'integer', 'min:0'],

            // The same, for an education level's list.
            'level_rows' => ['sometimes', 'array'],
            'level_rows.*.level_category_id' => ['required', 'integer'],
            'level_rows.*.fee_item_id' => ['required', 'integer'],
            'level_rows.*.fee_item_option_id' => ['nullable', 'integer'],
            'level_rows.*.remove' => ['boolean'],
            'level_rows.*.paid_upon_enrollment' => ['nullable', 'boolean'],
            'level_rows.*.prices' => ['present', 'array'],
            'level_rows.*.prices.*' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * `remove` is left off a row that is merely being priced, and an
     * absent boolean is false.
     */
    protected function prepareForValidation(): void
    {
        foreach (['rows', 'level_rows'] as $field) {
            $rows = $this->input($field);

            if (! is_array($rows)) {
                continue;
            }

            $this->merge([
                $field => array_map(
                    fn ($row) => is_array($row) ? $row + ['remove' => false, 'prices' => []] : $row,
                    $rows,
                ),
            ]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rows.*.prices.*.integer' => 'That does not read as an amount.',
            'rows.*.prices.*.min' => 'A price cannot be less than nothing.',
            'level_rows.*.prices.*.integer' => 'That does not read as an amount.',
            'level_rows.*.prices.*.min' => 'A price cannot be less than nothing.',
        ];
    }
}
