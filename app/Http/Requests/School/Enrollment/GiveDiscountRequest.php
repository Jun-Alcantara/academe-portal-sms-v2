<?php

namespace App\Http\Requests\School\Enrollment;

use App\Tenancy\CurrentSchool;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Giving an enrolled student one of the school's discounts. Picked from the
 * list, never typed: only an id of this school's discount types is taken.
 */
class GiveDiscountRequest extends FormRequest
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
        $schoolId = app(CurrentSchool::class)->id();

        return [
            'discount_type_id' => ['required', 'integer', Rule::exists('discount_types', 'id')->where('school_id', $schoolId)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'discount_type_id.required' => 'Pick a discount.',
            'discount_type_id.exists' => 'Pick a discount from your school\'s list.',
        ];
    }
}
