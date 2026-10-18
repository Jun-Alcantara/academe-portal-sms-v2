<?php

namespace App\Http\Requests\School\Staff;

use Illuminate\Foundation\Http\FormRequest;

/**
 * The full set of roles a staff member should hold from now on.
 */
class UpdateStaffRolesRequest extends FormRequest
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
            'roles.required' => 'Keep at least one role. To stop someone signing in, deactivate them instead.',
            'roles.min' => 'Keep at least one role. To stop someone signing in, deactivate them instead.',
        ];
    }
}
