<?php

namespace App\Http\Requests\School\Admission;

use App\Tenancy\CurrentSchool;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Correcting a student's number by hand. Any text the school uses, as long
 * as no other student of the school has it.
 */
class UpdateStudentNumberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['student_number' => trim((string) $this->input('student_number'))]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'student_number' => [
                'required',
                'string',
                'max:30',
                Rule::unique('students', 'student_number')
                    ->where('school_id', app(CurrentSchool::class)->getOrFail()->id)
                    ->ignore($this->route('student')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_number.unique' => 'Another student at your school already has this number.',
        ];
    }
}
