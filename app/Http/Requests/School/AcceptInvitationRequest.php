<?php

namespace App\Http\Requests\School;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class AcceptInvitationRequest extends FormRequest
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
             * The person types their own name here. The Super Admin only ever
             * entered an email, so this is the first and only time the name
             * that goes on records and history is spelt — by the person it
             * belongs to.
             */
            'name' => ['required', 'string', 'max:255'],

            /*
             * "confirmed" pairs this with password_confirmation, which is how
             * two boxes that do not match are refused.
             */
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }
}
