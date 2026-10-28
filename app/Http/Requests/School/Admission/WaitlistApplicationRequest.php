<?php

namespace App\Http\Requests\School\Admission;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Putting an application on the waiting list, with a note for the family
 * if staff want to add one.
 */
class WaitlistApplicationRequest extends FormRequest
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
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
