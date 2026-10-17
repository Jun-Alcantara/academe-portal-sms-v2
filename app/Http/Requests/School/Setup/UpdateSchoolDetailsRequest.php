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
     * Only the name and the logo.
     *
     * The prefix and the web address are shown on this screen and are
     * deliberately absent here: both end up in student numbers and on printed
     * documents, so changing them is its own piece of work. Leaving them out
     * of the rules is what refuses them when the form is posted directly.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'logo' => [
                'nullable', 'image', 'mimes:png,jpg,jpeg',
                'max:'.config('schools.max_logo_kilobytes'),
            ],
        ];
    }
}
