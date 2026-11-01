<?php

namespace App\Http\Requests\School\Payments;

use App\Enums\SchoolYearStatus;
use App\Models\BulkCharge;
use App\Models\FeeItem;
use App\Models\FeeItemOption;
use App\Models\SchoolYear;
use App\Tenancy\CurrentSchool;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A new bulk charge: a school year still open, a fee item in use (and one
 * of its sizes when it comes in sizes), the amount, a due date from today
 * on, who it is for, and the students ticked.
 *
 * Grade levels must be the school's own, and sections the school's own in
 * the chosen year. Whether the ticked students are still enrolled in that
 * group is checked by BulkCharges, with them locked.
 *
 * Money is whole centavos, so an integer; MoneyInput turns pesos into
 * centavos before anything leaves the browser.
 */
class StoreBulkChargeRequest extends FormRequest
{
    private ?FeeItem $feeItem = null;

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
        $isSchool = $this->input('target_type') === BulkCharge::FOR_SCHOOL;

        return [
            'school_year_id' => ['required', 'integer', Rule::in(self::openYearsOf()->modelKeys())],
            'fee_item_id' => ['required', 'integer', Rule::exists('fee_items', 'id')->where('school_id', $school->id)->whereNull('hidden_at')],
            'fee_item_option_id' => ['nullable', 'integer'],
            'amount' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'target_type' => ['required', 'string', Rule::in([BulkCharge::FOR_SCHOOL, BulkCharge::FOR_GRADE_LEVELS, BulkCharge::FOR_SECTIONS])],
            'target_ids' => $isSchool ? ['nullable', 'array'] : ['required', 'array', 'min:1', 'max:500'],
            'target_ids.*' => ['integer', 'distinct'],
            'student_year_ids' => ['required', 'array', 'min:1', 'max:5000'],
            'student_year_ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * A size picked from the item's own when it comes in sizes, none when it
     * doesn't; and the grade levels or sections picked all the school's,
     * the sections of the chosen year.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('fee_item_id')) {
                    return;
                }

                $options = $this->feeItem()->options;
                $picked = $this->input('fee_item_option_id');

                if ($options->isNotEmpty() && ! $options->contains('id', (int) $picked)) {
                    $validator->errors()->add('fee_item_option_id', "Pick a size of {$this->feeItem()->name}.");
                } elseif ($options->isEmpty() && $picked !== null) {
                    $validator->errors()->add('fee_item_option_id', "{$this->feeItem()->name} does not come in sizes.");
                }
            },
            function (Validator $validator) {
                $type = $this->input('target_type');

                if ($type === BulkCharge::FOR_SCHOOL || $validator->errors()->hasAny(['school_year_id', 'target_type', 'target_ids', 'target_ids.*'])) {
                    return;
                }

                $school = app(CurrentSchool::class)->getOrFail();
                $ids = $this->targetIds();

                $found = $type === BulkCharge::FOR_GRADE_LEVELS
                    ? $school->gradeLevels()->inUse()->whereKey($ids)->count()
                    : $school->sections()->where('school_year_id', $this->input('school_year_id'))->whereKey($ids)->count();

                if ($found !== count($ids)) {
                    $validator->errors()->add('target_ids', $type === BulkCharge::FOR_GRADE_LEVELS
                        ? 'Pick grade levels from your school\'s list.'
                        : 'Pick sections of the chosen school year.');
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
            'school_year_id.required' => 'Pick a school year.',
            'school_year_id.in' => 'Pick a school year that has not closed.',
            'fee_item_id.required' => 'Pick what the charge is for.',
            'fee_item_id.exists' => 'Pick a fee item from your school\'s list.',
            'amount.required' => 'Type the amount to charge each student.',
            'amount.min' => 'Type the amount to charge each student.',
            'due_on.required' => 'Pick a due date.',
            'due_on.after_or_equal' => 'The due date cannot be before today.',
            'target_type.required' => 'Pick who the charge is for.',
            'target_type.in' => 'Pick who the charge is for.',
            'target_ids.required' => 'Tick at least one to charge.',
            'target_ids.min' => 'Tick at least one to charge.',
            'student_year_ids.required' => 'Tick at least one student to charge.',
            'student_year_ids.min' => 'Tick at least one student to charge.',
        ];
    }

    /**
     * School years a charge can still be added to: every one not closed,
     * the active year first, then the newest.
     *
     * @return Collection<int, SchoolYear>
     */
    public static function openYearsOf(): Collection
    {
        return app(CurrentSchool::class)->getOrFail()->schoolYears()->orderByDesc('starts_on')->get()
            ->filter(fn (SchoolYear $year) => $year->allowsChanges())
            ->sortBy(fn (SchoolYear $year) => $year->status === SchoolYearStatus::Active ? 0 : 1)
            ->values();
    }

    public function schoolYear(): SchoolYear
    {
        return app(CurrentSchool::class)->getOrFail()->schoolYears()->findOrFail($this->validated('school_year_id'));
    }

    public function feeItem(): FeeItem
    {
        return $this->feeItem ??= FeeItem::query()->with('options')->findOrFail($this->input('fee_item_id'));
    }

    public function option(): ?FeeItemOption
    {
        $id = $this->validated('fee_item_option_id');

        return $id === null ? null : $this->feeItem()->options->firstWhere('id', (int) $id);
    }

    /**
     * @return array{amount: int, due_on: string, target_type: string, target_ids: list<int>}
     */
    public function details(): array
    {
        return [
            'amount' => (int) $this->validated('amount'),
            'due_on' => $this->validated('due_on'),
            'target_type' => $this->validated('target_type'),
            'target_ids' => $this->targetIds(),
        ];
    }

    /**
     * @return list<int>
     */
    public function studentYearIds(): array
    {
        return array_map(intval(...), array_values($this->validated('student_year_ids')));
    }

    /**
     * @return list<int>
     */
    private function targetIds(): array
    {
        return $this->input('target_type') === BulkCharge::FOR_SCHOOL
            ? []
            : array_values(array_unique(array_map(intval(...), (array) $this->input('target_ids', []))));
    }
}
