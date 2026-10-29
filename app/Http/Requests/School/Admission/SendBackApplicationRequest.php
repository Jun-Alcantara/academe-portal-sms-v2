<?php

namespace App\Http\Requests\School\Admission;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Sending an application back for changes. The note is required: it is
 * what tells the family what to fix, in the email and on the status page.
 */
class SendBackApplicationRequest extends FormRequest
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
            'note' => ['required', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'note.required' => 'Say what to change. The family reads it in the email and on the status page.',
        ];
    }
}
