<?php

namespace App\Http\Requests\School\Admission;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The school's admission settings: its privacy text, whether parents pick
 * the payment plan on the form, and what an approved family is told to do
 * next.
 */
class SaveAdmissionSettingsRequest extends FormRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'privacy_text' => ['nullable', 'string', 'max:10000'],
            'parents_pick_plan' => ['required', 'boolean'],
            'next_steps' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
