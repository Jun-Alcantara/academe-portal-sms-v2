<?php

namespace App\Http\Requests\School\Staff;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Who is being invited and which roles they start with.
 *
 * Whether the person inviting may give each role is checked by the
 * controller, through StaffRules, once the roles are found in this school.
 */
class InviteStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The email is unique across the whole system, not just the school: one
     * account per email, staff and guardian alike, so someone who works at two
     * schools needs two addresses.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'roles' => ['required', 'array', 'min:1'],
            'roles.*' => ['integer'],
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
        ];
    }
}
