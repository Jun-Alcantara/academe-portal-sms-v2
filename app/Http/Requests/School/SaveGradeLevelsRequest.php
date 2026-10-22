<?php

namespace App\Http\Requests\School;

use App\GradeLevels\SaveGradeLevels;
use App\Tenancy\CurrentSchool;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The Grade levels screen, saved as one picture of what is in use.
 *
 * The shape is the setup wizard's (see UpdateGradeLevelsRequest) and the
 * messages are worded the same way. What is extra here is that the picture
 * has to be current: it must name every group and grade level in use, once
 * each, and nothing else. See SaveGradeLevels.
 */
class SaveGradeLevelsRequest extends FormRequest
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
        $school = app(CurrentSchool::class)->getOrFail();

        return [
            'categories' => ['required', 'array', 'min:1'],
            'categories.*.id' => ['present', 'nullable', 'integer'],
            'categories.*.name' => ['required', 'string', 'max:255'],
            /*
             * Only this school's term sets exist as far as this rule is
             * concerned, so another school's id is refused like a made-up one.
             */
            'categories.*.term_set_id' => [
                'required', 'integer',
                Rule::exists('term_sets', 'id')->where('school_id', $school->id),
            ],
            'categories.*.grade_levels' => ['required', 'array', 'min:1'],
            'categories.*.grade_levels.*.id' => ['present', 'nullable', 'integer'],
            'categories.*.grade_levels.*.name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * A picture that leaves out something in use, names something that is
     * not, or names a row twice was drawn from a page that is out of date,
     * or was never drawn by the page at all. Either way it is refused whole
     * rather than read as an instruction to remove or move anything.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $isCurrent = app(SaveGradeLevels::class)->isCurrent(
                app(CurrentSchool::class)->getOrFail(),
                $this->input('categories'),
            );

            if (! $isCurrent) {
                $validator->errors()->add('categories', SaveGradeLevels::OUT_OF_DATE);
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'categories.required' => 'Your school needs at least one group with a grade level in it.',
            'categories.min' => 'Your school needs at least one group with a grade level in it.',
            'categories.*.name.required' => 'Give every group a name.',
            'categories.*.term_set_id.required' => 'Say which set of terms every group follows.',
            'categories.*.term_set_id.exists' => 'Choose one of the sets of terms your school has.',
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
