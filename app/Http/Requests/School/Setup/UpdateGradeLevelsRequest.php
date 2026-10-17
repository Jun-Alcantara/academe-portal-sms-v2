<?php

namespace App\Http\Requests\School\Setup;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGradeLevelsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The whole step arrives as one picture, and the order it arrives in is
     * the teaching order — groups lowest to highest, levels lowest to highest
     * inside each.
     *
     * Every group must name a term set and hold at least one grade level. A
     * group with neither is a group the school year step cannot ask dates
     * for and nothing can ever be enrolled into.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'categories' => ['required', 'array', 'min:1'],
            'categories.*.id' => ['present', 'nullable', 'integer'],
            'categories.*.name' => ['required', 'string', 'max:255'],
            'categories.*.term_set_id' => ['required', 'integer'],
            'categories.*.grade_levels' => ['required', 'array', 'min:1'],
            'categories.*.grade_levels.*.id' => ['present', 'nullable', 'integer'],
            'categories.*.grade_levels.*.name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'categories.required' => 'Add at least one group with a grade level in it before moving on.',
            'categories.min' => 'Add at least one group with a grade level in it before moving on.',
            'categories.*.name.required' => 'Give every group a name.',
            'categories.*.term_set_id.required' => 'Say which set of terms every group follows.',
            'categories.*.grade_levels.required' => 'Every group needs at least one grade level in it.',
            'categories.*.grade_levels.min' => 'Every group needs at least one grade level in it.',
            'categories.*.grade_levels.*.name.required' => 'Give every grade level a name.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['categories' => 'grade level groups'];
    }
}
