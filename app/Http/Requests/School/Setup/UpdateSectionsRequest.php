<?php

namespace App\Http\Requests\School\Setup;

use App\Sections\SectionNameKey;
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
     * Skipped says the admin pressed Skip for now rather than Continue, so
     * the dashboard can remind them about sections later. Left out, it is
     * a Continue.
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
            'skipped' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Two sections of the same grade level cannot share a name, because the pair is
     * how staff tell one from the other on a list. Names that differ only in
     * case or accents count as the same, as they do in the database.
     */
    public function after(): array
    {
        return [
            function ($validator) {
                $seen = [];

                foreach ($this->input('sections', []) as $index => $section) {
                    $key = SectionNameKey::for($section['grade_level_id'] ?? null, (string) ($section['name'] ?? ''));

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
