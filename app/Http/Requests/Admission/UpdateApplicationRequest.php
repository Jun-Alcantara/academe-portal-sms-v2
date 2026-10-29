<?php

namespace App\Http\Requests\Admission;

use App\Admission\RememberedApplication;
use App\Enums\AdmissionFieldType;
use App\Enums\ApplicationStatus;
use App\Models\AdmissionFormField;
use App\Models\Application;
use App\Models\SchoolYear;
use Illuminate\Validation\Validator;

/**
 * A family sending back an application the school returned for changes.
 *
 * The same checks as a first send (see SubmitApplicationRequest), with
 * three differences. The school year is the application's own, and it only
 * has to be not closed: the school asked for the change, so admission being
 * turned off since does not stop it. A file already sent with the
 * application can be kept rather than attached again. And it does not count
 * towards the hourly limit on new applications, since it is not one.
 *
 * The application is the one the parent found on the status page, never one
 * named in the request.
 */
class UpdateApplicationRequest extends SubmitApplicationRequest
{
    public const NOT_OPEN = 'This application can no longer be changed. Open the status page to see where it stands.';

    public const YEAR_CLOSED = 'That school year has closed, so the application can no longer be changed.';

    private Application|false|null $application = false;

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->application()?->status !== ApplicationStatus::NeedsChanges) {
                    $validator->errors()->add(self::FORM_ERROR, self::NOT_OPEN);
                }
            },
            ...parent::after(),
        ];
    }

    /**
     * The application being changed, while the school is waiting on the
     * family's changes; null otherwise.
     */
    public function application(): ?Application
    {
        if ($this->application === false) {
            $this->application = app(RememberedApplication::class)->find($this, $this->school(), ['schoolYear', 'documents']);
        }

        return $this->application;
    }

    /**
     * The application's own year, when that is what was sent and the year is
     * not closed. Never another year.
     */
    public function chosenYear(): ?SchoolYear
    {
        $year = $this->application()?->schoolYear;
        $sent = $this->answerOfType(AdmissionFieldType::SchoolYear);

        return $year !== null && is_numeric($sent) && (int) $sent === $year->id && $year->allowsChanges()
            ? $year
            : null;
    }

    /**
     * A file already sent with this application, for this question, is kept
     * as it is. Anything else is checked like a new file.
     */
    protected function fileProblem(AdmissionFormField $field): ?string
    {
        if ($this->keptDocumentId($field->key) !== null) {
            return null;
        }

        return parent::fileProblem($field);
    }

    /**
     * The id of the file already sent for a question, when the answer keeps
     * it and it really is this application's file for that question.
     */
    public function keptDocumentId(string $key): ?int
    {
        $answer = $this->answer($key);
        $id = is_array($answer) && self::tokenOf($answer) === null ? ($answer['document_id'] ?? null) : null;

        if (! is_numeric($id)) {
            return null;
        }

        $document = $this->application()?->documents
            ->first(fn ($document) => $document->id === (int) $id && $document->field_key === $key);

        return $document?->id;
    }

    protected function countsAsSent(): bool
    {
        return false;
    }

    protected function closedMessage(): string
    {
        return self::YEAR_CLOSED;
    }
}
