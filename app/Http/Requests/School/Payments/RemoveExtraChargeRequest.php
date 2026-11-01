<?php

namespace App\Http\Requests\School\Payments;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Removing an extra charge added by mistake. The reason is required: it
 * stays on the student's record next to the charge.
 */
class RemoveExtraChargeRequest extends FormRequest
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
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Say why the charge is being removed. It stays on the student\'s record.',
        ];
    }
}
