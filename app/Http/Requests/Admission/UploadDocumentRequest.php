<?php

namespace App\Http\Requests\Admission;

use App\Admission\AdmissionForm;
use App\Enums\AdmissionFieldType;
use App\Models\AdmissionFormField;
use App\Tenancy\CurrentSchool;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/**
 * One file a parent chose for a document on the admission form.
 *
 * The type is read from the file's contents, never its name, so a renamed
 * file is refused for what it really is. Only a question of this school's
 * form that takes a file can be answered this way.
 */
class UploadDocumentRequest extends FormRequest
{
    /** The largest file a parent may attach, in kilobytes. */
    public const MAX_KILOBYTES = 10 * 1024;

    /** @var list<string> what a document may be */
    public const TYPES = ['jpg', 'jpeg', 'png', 'pdf'];

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'field' => ['required', 'string', Rule::in($this->fileFieldKeys())],
            'file' => ['required', File::types(self::TYPES)->max(self::MAX_KILOBYTES)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'field.in' => 'This page is out of date. Reload it and choose the file again.',
            'file.required' => 'Choose a file to attach.',
            'file.uploaded' => 'The file could not be uploaded. Files must be 10MB or smaller.',
            'file.mimes' => 'Only JPG, PNG and PDF files can be attached.',
            'file.max' => 'The file is larger than 10MB. Attach a smaller one.',
        ];
    }

    /**
     * @return list<string>
     */
    private function fileFieldKeys(): array
    {
        return app(AdmissionForm::class)->fields(app(CurrentSchool::class)->getOrFail())
            ->filter(fn (AdmissionFormField $field) => $field->type === AdmissionFieldType::File)
            ->keys()
            ->all();
    }
}
