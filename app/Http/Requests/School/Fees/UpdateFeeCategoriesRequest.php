<?php

namespace App\Http\Requests\School\Fees;

use App\Models\FeeCategory;
use App\Tenancy\CurrentSchool;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFeeCategoriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * How the school groups its fee items — the whole short list, in the
     * order it is shown.
     *
     * An empty list is allowed: a school that decides it does not want
     * groups after all should be able to say so, and its items simply
     * become ungrouped.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'categories' => ['present', 'array'],
            'categories.*.id' => ['present', 'nullable', 'integer'],
            'categories.*.name' => ['required', 'string', 'max:255'],
        ];
    }

    /** Two groups at one school cannot share a name. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $categories = $this->input('categories', []);

            if (! is_array($categories)) {
                return;
            }

            $seen = [];

            foreach ($categories as $index => $category) {
                $name = mb_strtolower(trim((string) ($category['name'] ?? '')));

                if ($name === '') {
                    continue;
                }

                if (isset($seen[$name]) || $this->clashesWithSaved($name, $category['id'] ?? null)) {
                    $validator->errors()->add(
                        "categories.{$index}.name",
                        'You already have a group with this name.',
                    );
                }

                $seen[$name] = true;
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['categories.*.name.required' => 'Give every group a name.'];
    }

    private function clashesWithSaved(string $name, mixed $id): bool
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return $school->feeCategories()
            ->when($id !== null, fn ($query) => $query->whereKeyNot($id))
            ->get()
            ->contains(fn (FeeCategory $category) => mb_strtolower(trim($category->name)) === $name);
    }
}
