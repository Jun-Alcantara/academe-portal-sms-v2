<?php

namespace App\Http\Requests\School\Fees;

use App\Enums\DiscountKind;
use App\Tenancy\CurrentSchool;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveDiscountTypesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The school's discounts: the whole list, in the order they apply.
     *
     * A percentage arrives in basis points (5000 is 50%) and can be no more
     * than 100%; a fixed sum arrives in centavos. Every discount names at
     * least one fee item, and only this school's items still in use.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $schoolId = app(CurrentSchool::class)->id();

        return [
            'discounts' => ['present', 'array'],
            'discounts.*.id' => ['present', 'nullable', 'integer'],
            'discounts.*.name' => ['required', 'string', 'max:255'],
            'discounts.*.kind' => ['required', Rule::enum(DiscountKind::class)],
            'discounts.*.amount' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'discounts.*.fee_item_ids' => ['required', 'array', 'min:1'],
            'discounts.*.fee_item_ids.*' => [
                'integer',
                Rule::exists('fee_items', 'id')->where('school_id', $schoolId)->whereNull('hidden_at'),
            ],
        ];
    }

    /**
     * Two discounts cannot share a name, and a percentage stops at 100%.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $discounts = $this->input('discounts', []);

            if (! is_array($discounts)) {
                return;
            }

            $seen = [];

            foreach ($discounts as $index => $discount) {
                $name = mb_strtolower(trim((string) ($discount['name'] ?? '')));

                if ($name !== '' && isset($seen[$name])) {
                    $validator->errors()->add("discounts.{$index}.name", 'You already have a discount with this name.');
                }

                $seen[$name] = true;

                if (($discount['kind'] ?? null) === DiscountKind::Percentage->value && (int) ($discount['amount'] ?? 0) > 100_00) {
                    $validator->errors()->add("discounts.{$index}.amount", 'A percentage can be no more than 100%.');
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
            'discounts.*.name.required' => 'Give every discount a name.',
            'discounts.*.amount.required' => 'Say how much this discount takes off.',
            'discounts.*.amount.min' => 'A discount has to take something off.',
            'discounts.*.fee_item_ids.required' => 'Tick at least one fee item this discount comes off.',
            'discounts.*.fee_item_ids.min' => 'Tick at least one fee item this discount comes off.',
            'discounts.*.fee_item_ids.*.exists' => 'One of the ticked fee items is no longer offered.',
        ];
    }
}
