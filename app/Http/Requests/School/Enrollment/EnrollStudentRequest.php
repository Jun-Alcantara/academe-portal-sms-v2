<?php

namespace App\Http\Requests\School\Enrollment;

use App\Enrollment\EnrollmentChoices;
use App\Enrollment\StudentDiscounts;
use App\Enums\Permission;
use App\Models\StudentYear;
use App\Tenancy\CurrentSchool;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Enrolling a student: a section of their grade level in their year, a plan
 * complete for that grade level, a size for anything that comes in sizes on
 * that plan, and any discounts.
 *
 * Every choice is checked against EnrollmentChoices, the same answer that
 * drew the screen. Discounts need Give discounts as well as Enroll
 * students (settled on SV-028); sent without it, the whole save is refused.
 */
class EnrollStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->discountTypeIds() === [] || $this->user()->can(Permission::GiveDiscounts->value);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $school = app(CurrentSchool::class)->getOrFail();
        $record = $this->record();
        $choices = app(EnrollmentChoices::class);

        return [
            'section_id' => ['required', 'integer', Rule::in($choices->sections($record)->modelKeys())],
            'payment_plan_id' => ['required', 'integer', Rule::in($choices->planIds($school, $record))],
            'sizes' => ['nullable', 'array'],
            'sizes.*' => ['integer'],
            'discount_type_ids' => array_filter(['nullable', 'array', $school->allows_multiple_discounts ? null : 'max:1']),
            'discount_type_ids.*' => ['integer', 'distinct', Rule::in($school->discountTypes()->pluck('id')->all())],
        ];
    }

    /**
     * Every thing that comes in sizes on the chosen plan has one of its
     * priced sizes picked.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->has('payment_plan_id')) {
                return;
            }

            $choices = app(EnrollmentChoices::class);
            $picked = (array) $this->input('sizes', []);

            foreach ($choices->sizes($choices->rows($this->record()), (int) $this->input('payment_plan_id')) as $feeItemId => $rows) {
                $allowed = array_map(fn ($row) => (int) $row->fee_item_option_id, $rows);

                if (! in_array((int) ($picked[$feeItemId] ?? 0), $allowed, true)) {
                    $validator->errors()->add("sizes.{$feeItemId}", "Pick a size of {$rows[0]->feeItem->name}.");
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'section_id.required' => 'Pick a section.',
            'section_id.in' => 'Pick one of the sections of this grade level in this school year.',
            'payment_plan_id.required' => 'Pick a payment plan.',
            'payment_plan_id.in' => 'Pick one of the payment plans offered for this grade level.',
            'discount_type_ids.max' => StudentDiscounts::oneOnly(),
            'discount_type_ids.*.in' => 'Pick discounts from your school\'s list.',
        ];
    }

    private function record(): StudentYear
    {
        return $this->route('year');
    }

    /**
     * @return list<mixed>
     */
    private function discountTypeIds(): array
    {
        return array_values(array_filter((array) $this->input('discount_type_ids', [])));
    }
}
