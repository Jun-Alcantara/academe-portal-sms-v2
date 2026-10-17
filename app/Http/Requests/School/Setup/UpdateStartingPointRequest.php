<?php

namespace App\Http\Requests\School\Setup;

use App\Models\SetupTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStartingPointRequest extends FormRequest
{
    /** What "start from scratch" is called on the wire. */
    public const SCRATCH = 'scratch';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * One answer, and it is a string rather than a nullable id on purpose.
     *
     * "Start from scratch" is a real choice, not the absence of one, and a
     * null id cannot tell the two apart — an admin who pressed on without
     * choosing anything would arrive here looking exactly like an admin who
     * chose to build their own. A named value keeps them separate.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'starting_point' => [
                'required', 'string',
                Rule::in([self::SCRATCH, ...SetupTemplate::query()->pluck('id')->map(strval(...))]),
            ],
        ];
    }

    /**
     * The template chosen, or null for starting from scratch.
     */
    public function template(): ?SetupTemplate
    {
        $value = $this->validated('starting_point');

        return $value === self::SCRATCH ? null : SetupTemplate::find($value);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'starting_point.required' => 'Pick a ready-made setup, or choose to start from scratch.',
            'starting_point.in' => 'That ready-made setup is no longer available.',
        ];
    }
}
