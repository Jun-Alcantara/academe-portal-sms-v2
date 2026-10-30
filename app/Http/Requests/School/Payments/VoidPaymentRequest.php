<?php

namespace App\Http\Requests\School\Payments;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Voiding a payment. The reason is required: it stays on the payment and
 * goes to the family in the email.
 */
class VoidPaymentRequest extends FormRequest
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
            'reason.required' => 'Say why the payment is being voided. The family reads it in the email.',
        ];
    }
}
