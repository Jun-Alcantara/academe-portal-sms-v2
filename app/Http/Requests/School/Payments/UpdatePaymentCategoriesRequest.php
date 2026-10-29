<?php

namespace App\Http\Requests\School\Payments;

use App\Payments\SyncPaymentCategories;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdatePaymentCategoriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Every payment category but Cash, in the order they are shown. Cash is
     * built in, so it is never sent. An empty list is allowed: a school that
     * only ever takes cash can say so.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'categories' => ['present', 'array', 'max:50'],
            'categories.*.id' => ['present', 'nullable', 'integer'],
            'categories.*.name' => ['required', 'string', 'max:60'],
        ];
    }

    /** No two categories share a name, and none is a second Cash. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $categories = $this->input('categories', []);

            if (! is_array($categories)) {
                return;
            }

            $seen = ['cash'];

            foreach ($categories as $index => $category) {
                $name = trim((string) ($category['name'] ?? ''));

                if ($name === '') {
                    continue;
                }

                if (collect($seen)->contains(fn (string $taken) => SyncPaymentCategories::same($taken, $name))) {
                    $validator->errors()->add(
                        "categories.{$index}.name",
                        SyncPaymentCategories::same($name, 'Cash') ? 'Cash is already on the list.' : 'You already have a category with this name.',
                    );
                }

                $seen[] = $name;
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'categories.*.name.required' => 'Give every category a name.',
            'categories.*.name.max' => 'Keep the name to 60 characters.',
        ];
    }
}
