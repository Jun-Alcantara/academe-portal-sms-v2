<?php

namespace App\Http\Requests\School\Enrollment;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Cancelling an enrollment made by mistake. The reason is required: it is
 * kept in the student's history, beside who cancelled and when.
 */
class CancelEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Say why. It is kept in the student\'s history.',
        ];
    }
}
