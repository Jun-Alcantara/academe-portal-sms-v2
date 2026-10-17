<?php

namespace App\Http\Requests\School\Setup;

use App\Tenancy\CurrentSchool;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateSchoolYearRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after:starts_on'],

            'terms' => ['required', 'array'],
            'terms.*.term_id' => ['required', 'integer'],

            /*
             * A term has to sit inside the school year it belongs to. Dates
             * that fall outside it would put a term in a year it is not part
             * of, and everything that later asks "which term is this date
             * in" would have two answers or none.
             */
            'terms.*.starts_on' => [
                'required', 'date',
                'after_or_equal:starts_on', 'before_or_equal:ends_on',
            ],
            'terms.*.ends_on' => [
                'required', 'date',
                'after:terms.*.starts_on',
                'before_or_equal:ends_on',
            ],
        ];
    }

    /**
     * Every term of every term set actually in use needs dates, and nothing
     * else may be sent.
     *
     * Checked here rather than with a rule because the set of terms that need
     * answering is not a fixed list — it is whatever the grade levels step
     * left behind, which is different for every school.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $school = app(CurrentSchool::class)->getOrFail();
                $required = $school->termsInUse()->pluck('id')->all();
                $given = array_map(
                    static fn (array $term) => (int) $term['term_id'],
                    $this->validated('terms'),
                );

                sort($required);
                sort($given);

                if ($required !== $given) {
                    $validator->errors()->add(
                        'terms',
                        'Fill in the dates for every term your school uses.',
                    );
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
            'ends_on.after' => 'The school year has to end after it starts.',
            'terms.*.starts_on.after_or_equal' => 'A term cannot start before the school year does.',
            'terms.*.starts_on.before_or_equal' => 'A term cannot start after the school year ends.',
            'terms.*.ends_on.after' => 'A term has to end after it starts.',
            'terms.*.ends_on.before_or_equal' => 'A term cannot end after the school year does.',
        ];
    }
}
