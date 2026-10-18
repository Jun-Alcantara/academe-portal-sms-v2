<?php

namespace App\Http\Requests\School\Staff;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStaffAvatarRequest extends FormRequest
{
    /**
     * Who may do this is not decided here. The route already asks for Manage
     * staff, and whether this particular person is within the actor's reach
     * is StaffRules' to say, in the controller, the same as every other
     * change to a staff member.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The picture itself, and nothing else.
     *
     * Required: taking the picture away has its own address, so an empty
     * upload here is a mistake rather than an instruction.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'avatar' => [
                'required', 'image', 'mimes:png,jpg,jpeg,webp',
                'max:'.config('schools.max_avatar_kilobytes'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $megabytes = round(config('schools.max_avatar_kilobytes') / 1024, 1);

        return [
            'avatar.required' => 'Choose a picture first.',
            'avatar.image' => 'That file is not a picture.',
            'avatar.mimes' => 'A profile picture has to be a PNG, JPG or WEBP.',
            'avatar.max' => "A profile picture has to be smaller than {$megabytes}MB.",
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['avatar' => 'profile picture'];
    }
}
