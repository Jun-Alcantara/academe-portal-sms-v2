<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Who the Super Admin is adding to a school, and the roles they start with.
 */
class StoreSchoolUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The email is unique across the whole system: one account per email.
     * Every role must be one of this school's own.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => [
                'integer',
                Rule::exists('roles', 'id')->where('school_id', $this->route('school')->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'This email already belongs to an account. Each person needs their own email.',
            'roles.required' => 'Give them at least one role.',
            'roles.min' => 'Give them at least one role.',
            'roles.*.exists' => 'That role is not one of this school\'s.',
        ];
    }
}
