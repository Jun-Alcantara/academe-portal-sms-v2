<?php

namespace App\Http\Requests\School\Staff;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A staff member's name, and their email while they have not yet joined.
 *
 * Once they have accepted, the email is theirs and stays as it is: it is how
 * they sign in. Before that, changing it is how a mistyped address is fixed,
 * and a fresh link goes to the new one.
 */
class UpdateStaffRequest extends FormRequest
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
        $staff = $this->route('staff');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => $staff->hasNotJoined()
                ? ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff)]
                : ['sometimes', Rule::in([$staff->email])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'This email already belongs to an account. Each person needs their own email.',
            'email.in' => 'The email cannot be changed once they have joined.',
        ];
    }
}
