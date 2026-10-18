<?php

namespace App\Http\Requests\School\Fees;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDueDatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * One school year's due dates: a plan payment id against the day it
     * falls due, or nothing at all.
     *
     * Every date is nullable on purpose. A year whose dates are not all
     * filled in is unfinished, not wrong, and a date typed by mistake has
     * to be clearable.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'school_year_id' => ['required', 'integer'],
            'due_dates' => ['present', 'array'],
            'due_dates.*' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'due_dates.*.date' => 'That does not read as a date.',
        ];
    }
}
