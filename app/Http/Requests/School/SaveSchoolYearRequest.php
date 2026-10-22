<?php

namespace App\Http\Requests\School;

use App\Enums\SchoolYearStatus;
use App\Models\SchoolYear;
use App\Tenancy\CurrentSchool;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Adding a school year, or correcting one that has not closed.
 *
 * The shape of a school year is the same here as in the setup wizard, and
 * the rules are deliberately worded the same way. See
 * App\Http\Requests\School\Setup\UpdateSchoolYearRequest. What is extra here
 * is that a school may only plan one year ahead.
 */
class SaveSchoolYearRequest extends FormRequest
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
     * The year being corrected, or null when one is being added.
     */
    private function schoolYear(): ?SchoolYear
    {
        $schoolYear = $this->route('schoolYear');

        return $schoolYear instanceof SchoolYear ? $schoolYear : null;
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->onlyOneYearAhead($validator),
            fn (Validator $validator) => $this->everyTermInUseIsDated($validator),
        ];
    }

    /**
     * A school plans one year ahead at a time.
     *
     * Checked on the server and not only by hiding the button: closing the
     * running year hands over to "the" upcoming one, and that is only ever
     * one question with one answer while this holds.
     */
    private function onlyOneYearAhead(Validator $validator): void
    {
        if ($this->schoolYear() !== null) {
            return;
        }

        $alreadyWaiting = app(CurrentSchool::class)->getOrFail()
            ->schoolYears()
            ->where('status', SchoolYearStatus::Upcoming)
            ->exists();

        if ($alreadyWaiting) {
            $validator->errors()->add(
                'name',
                'You already have a school year waiting to start. Only one can be planned ahead at a time.',
            );
        }
    }

    /**
     * Every term of every term set actually in use needs dates, and nothing
     * else may be sent.
     *
     * Checked here rather than with a rule because the set of terms that need
     * answering is not a fixed list. It is whatever the grade levels leave
     * behind, which is different for every school.
     */
    private function everyTermInUseIsDated(Validator $validator): void
    {
        if ($validator->errors()->isNotEmpty()) {
            return;
        }

        /*
         * A closed year is refused by the controller, with a 403. Asking it
         * for its terms first could fail on a year with no record at all.
         */
        if ($this->schoolYear() !== null && ! $this->schoolYear()->allowsChanges()) {
            return;
        }

        /*
         * Asked of this year, not of the groups as they are now: a running
         * year keeps the term sets it started with, so its dates are still
         * the ones it needs after a group's term set has changed.
         */
        $school = app(CurrentSchool::class)->getOrFail();
        $required = $school->termsInUse($this->schoolYear())->pluck('id')->all();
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
