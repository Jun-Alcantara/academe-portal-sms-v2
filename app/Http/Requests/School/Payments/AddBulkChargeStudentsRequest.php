<?php

namespace App\Http\Requests\School\Payments;

use Illuminate\Foundation\Http\FormRequest;

/**
 * More students for a bulk charge already made: the ones ticked. Whether
 * each is still enrolled in the group and without this charge is checked
 * by BulkCharges, with them locked.
 */
class AddBulkChargeStudentsRequest extends FormRequest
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
        return [
            'student_year_ids' => ['required', 'array', 'min:1', 'max:5000'],
            'student_year_ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_year_ids.required' => 'Tick at least one student to add.',
            'student_year_ids.min' => 'Tick at least one student to add.',
        ];
    }

    /**
     * @return list<int>
     */
    public function studentYearIds(): array
    {
        return array_map(intval(...), array_values($this->validated('student_year_ids')));
    }
}
