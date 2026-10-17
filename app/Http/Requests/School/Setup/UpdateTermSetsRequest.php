<?php

namespace App\Http\Requests\School\Setup;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTermSetsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The whole step arrives as one picture, in the order it is shown.
     *
     * At least one term set, and every term set with at least one term: a
     * term set with no terms cannot have dates filled in for it later, so
     * letting it through only moves the failure somewhere harder to explain.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'term_sets' => ['required', 'array', 'min:1'],
            'term_sets.*.id' => ['present', 'nullable', 'integer'],
            'term_sets.*.name' => ['required', 'string', 'max:255'],
            'term_sets.*.terms' => ['required', 'array', 'min:1'],
            'term_sets.*.terms.*.id' => ['present', 'nullable', 'integer'],
            'term_sets.*.terms.*.name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'term_sets.required' => 'Add at least one set of terms before moving on.',
            'term_sets.min' => 'Add at least one set of terms before moving on.',
            'term_sets.*.terms.required' => 'Every set of terms needs at least one term in it.',
            'term_sets.*.terms.min' => 'Every set of terms needs at least one term in it.',
            'term_sets.*.name.required' => 'Give every set of terms a name.',
            'term_sets.*.terms.*.name.required' => 'Give every term a name.',
        ];
    }
}
