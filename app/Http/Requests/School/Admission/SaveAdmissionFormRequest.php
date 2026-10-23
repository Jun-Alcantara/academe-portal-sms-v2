<?php

namespace App\Http\Requests\School\Admission;

use App\Admission\FormPicture;
use App\Tenancy\CurrentSchool;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * The whole admission form from the builder, to save live or as a draft.
 *
 * The shape is checked here; what may change is FormPicture's to say, so
 * the same rules hold whichever button was pressed. The builder also sends
 * the version of the form it was drawn from, and a page left open while the
 * form or its draft changed elsewhere is refused rather than undoing that.
 */
class SaveAdmissionFormRequest extends FormRequest
{
    public const OUT_OF_DATE = 'This page is out of date. Reload it and make your change again.';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'version' => ['required', 'string'],
            'groups' => ['required', 'array'],
            'groups.*.key' => ['required', 'string', 'max:64', 'distinct'],
            'groups.*.label' => ['required', 'string', 'max:255'],
            'groups.*.fields' => ['present', 'array'],
            'groups.*.fields.*.key' => ['required', 'string', 'max:64', 'distinct'],
            'groups.*.fields.*.label' => ['required', 'string', 'max:255'],
            'groups.*.fields.*.type' => ['required', 'string'],
            'groups.*.fields.*.options' => ['present', 'array'],
            'groups.*.fields.*.options.*' => ['nullable', 'string', 'max:255'],
            'groups.*.fields.*.helpText' => ['nullable', 'string', 'max:1000'],
            'groups.*.fields.*.width' => ['required', 'in:full,half'],
            'groups.*.fields.*.required' => ['required', 'boolean'],
            'groups.*.fields.*.enabled' => ['required', 'boolean'],
            'groups.*.fields.*.showIf' => ['nullable', 'array'],
            'groups.*.fields.*.showIf.field' => ['required_with:groups.*.fields.*.showIf', 'string'],
            'groups.*.fields.*.showIf.equals' => ['required_with:groups.*.fields.*.showIf', 'string'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                // A post of the wrong shape has its own messages from the rules.
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $school = app(CurrentSchool::class)->getOrFail();
                $picture = app(FormPicture::class);

                if ($this->input('version') !== $picture->version($school)) {
                    $validator->errors()->add('form', self::OUT_OF_DATE);

                    return;
                }

                foreach ($picture->problems($school, $this->input('groups')) as $key => $message) {
                    $validator->errors()->add($key, $message);
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'groups.*.fields.*.label.required' => 'Give the question a label.',
            'groups.*.label.required' => 'Give the group a name.',
            'groups.*.fields.*.key.distinct' => self::OUT_OF_DATE,
        ];
    }
}
