<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSchoolRequest extends FormRequest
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
            /*
             * The shape of a hostname label: lowercase letters, digits and
             * hyphens, starting and ending with a letter or digit. Checked
             * here and not only in the browser, because a subdomain that is
             * not a valid hostname produces a school nobody can ever reach.
             */
            'subdomain' => [
                'required', 'string', 'max:63',
                'regex:/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/',
                Rule::notIn(config('schools.reserved_subdomains')),
                Rule::unique('schools', 'subdomain'),
            ],

            'name' => ['required', 'string', 'max:255'],

            /*
             * Deliberately not unique. Two schools may use the same code,
             * because a student number is only ever used inside its own school.
             */
            'prefix' => ['required', 'string', 'alpha_num', 'max:10'],

            'logo' => [
                'required', 'image', 'mimes:png,jpg,jpeg',
                'max:'.config('schools.max_logo_kilobytes'),
            ],

            /*
             * Every account in the whole system has its own email (staff and
             * guardians alike), so this is checked against all of them, not
             * just against this school's.
             */
            'admin_email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'subdomain.regex' => 'The web address may only use lowercase letters, numbers and hyphens, and must start and end with a letter or number.',
            'subdomain.not_in' => 'That web address is kept by the system and cannot be used by a school.',
            'subdomain.unique' => 'Another school already uses that web address.',
            'admin_email.unique' => 'An account with that email already exists.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'subdomain' => 'web address',
            'prefix' => 'school prefix',
            'admin_email' => "school admin's email",
        ];
    }

    /**
     * Trim and lowercase the web address before it is checked, so a stray
     * capital or a trailing space is tidied rather than refused.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('subdomain')) {
            $this->merge(['subdomain' => strtolower(trim((string) $this->input('subdomain')))]);
        }
    }
}
