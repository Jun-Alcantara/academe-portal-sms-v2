<?php

namespace App\Http\Requests\School\Setup;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSectionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Sections may be empty. This is the one step of setup that can be
     * skipped, because a school that has not decided its sections yet should
     * not be held out of its own system over it.
     *
     * No adviser is accepted. There are no teachers to pick from until staff
     * invites exist, so the screen does not ask and this does not take one.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'sections' => ['present', 'array'],
            'sections.*.id' => ['present', 'nullable', 'integer'],
            'sections.*.grade_level_id' => ['required', 'integer'],
            'sections.*.name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Two sections of the same grade level cannot share a name, because the pair is
     * how staff tell one from the other on a list.
     */
    public function after(): array
    {
        return [
            function ($validator) {
                $seen = [];

                foreach ($this->input('sections', []) as $index => $section) {
                    $key = ($section['grade_level_id'] ?? '').'|'.mb_strtolower(trim((string) ($section['name'] ?? '')));

                    if (isset($seen[$key])) {
                        $validator->errors()->add(
                            "sections.{$index}.name",
                            'That grade level already has a section with this name.',
                        );
                    }

                    $seen[$key] = true;
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sections.*.name.required' => 'Give every section a name.',
            'sections.*.grade_level_id.required' => 'Say which grade level every section belongs to.',
        ];
    }
}
