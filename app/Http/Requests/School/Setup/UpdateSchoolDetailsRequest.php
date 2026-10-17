<?php

namespace App\Http\Requests\School\Setup;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSchoolDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The name, the logo and the school code.
     *
     * The code is editable here and nowhere else. It goes inside every student
     * number the school ever gives out, so changing it once numbers exist
     * would leave two shapes of number in one school — but during setup there
     * are no students, no numbers and nothing printed, so this is the one
     * moment it costs nothing to correct a code the Super Admin typed wrong.
     * The route itself is what limits it: setup is unreachable once the school
     * is open.
     *
     * Deliberately not unique, the same as when the school was created: two
     * schools may use the same code, because a student number is only ever
     * used inside its own school.
     *
     * The web address is not here and is not shown. It is how every request
     * finds its school and it is already in links that have been sent out, so
     * changing it is its own piece of work.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'prefix' => ['required', 'string', 'alpha_num', 'max:10'],
            'logo' => [
                'nullable', 'image', 'mimes:png,jpg,jpeg',
                'max:'.config('schools.max_logo_kilobytes'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'prefix.required' => 'Give your school a short code.',
            'prefix.alpha_num' => 'A school code can only hold letters and numbers.',
            'prefix.max' => 'A school code can be at most 10 letters or numbers.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['prefix' => 'school code'];
    }
}
