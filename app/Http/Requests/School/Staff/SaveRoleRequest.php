<?php

namespace App\Http\Requests\School\Staff;

use App\Enums\Permission;
use App\Tenancy\CurrentSchool;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A role's name and the permissions ticked on it, for creating or changing
 * one. Only the School Admin gets here — the route says so.
 */
class SaveRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Names are unique within the school, which also keeps anyone from making
     * a second "School Admin" that looks like the real one but is not.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('roles', 'name')
                    ->where('school_id', app(CurrentSchool::class)->getOrFail()->id)
                    ->ignore($this->route('role')),
            ],
            'permissions' => ['present', 'array'],
            'permissions.*' => ['string', Rule::enum(Permission::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.unique' => 'Your school already has a role with this name.',
        ];
    }
}
