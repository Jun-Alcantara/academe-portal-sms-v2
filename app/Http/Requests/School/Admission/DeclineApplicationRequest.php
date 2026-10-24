<?php

namespace App\Http\Requests\School\Admission;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Declining an application. The reason is required: it goes to the family
 * in the email, so they know where they stand.
 */
class DeclineApplicationRequest extends FormRequest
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
            'reason.required' => 'Give a reason. It is sent to the family in the email.',
        ];
    }
}
