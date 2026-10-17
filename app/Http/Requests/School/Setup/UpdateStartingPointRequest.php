<?php

namespace App\Http\Requests\School\Setup;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStartingPointRequest extends FormRequest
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
            /*
             * Present but null means "start from scratch" — a real answer.
             * Absent means no answer was given at all, which is what the
             * screen refuses to move past.
             */
            'setup_template_id' => [
                'present', 'nullable', 'integer',
                Rule::exists('setup_templates', 'id'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'setup_template_id.present' => 'Pick a ready-made setup, or choose to start from scratch.',
            'setup_template_id.exists' => 'That ready-made setup is no longer available.',
        ];
    }
}
