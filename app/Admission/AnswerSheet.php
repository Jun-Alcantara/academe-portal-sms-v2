<?php

namespace App\Admission;

use App\Enums\AdmissionFieldType;
use App\Enums\StudentCategory;
use App\Models\AdmissionFormField;
use App\Models\AdmissionFormGroup;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\GradeLevel;
use App\Models\LevelCategory;
use Illuminate\Support\Carbon;

/**
 * An application's answers laid out for staff to read: grouped and ordered
 * as on the form, each under its question, ready to show as text.
 *
 * Grouped by the form as it is now, but nothing is lost when the form has
 * changed since: a question since turned off or removed still shows its
 * answer under its old label, at the end, in a group of its own if its
 * group is gone. Only questions the parent was actually shown appear,
 * which are exactly the keys kept in the answers.
 */
class AnswerSheet
{
    /**
     * @param  list<string>  $leaveOut  keys of groups not to show, such as "Applying for" on a student's page
     * @return list<array{key: string, label: string, answers: list<array{key: string, label: string, value: string|null, document: array{name: string, url: string}|null, isFile: bool}>}>
     */
    public function for(Application $application, array $leaveOut = []): array
    {
        $answers = $application->answers ?? [];

        $fields = AdmissionFormField::query()
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->filter(fn (AdmissionFormField $field) => array_key_exists($field->key, $answers))
            ->groupBy('admission_form_group_id');

        // Groups still on the form first, in order; any removed since come after.
        $groups = AdmissionFormGroup::query()
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->reject(fn (AdmissionFormGroup $group) => in_array($group->key, $leaveOut, true))
            ->sortBy(fn (AdmissionFormGroup $group) => $group->removed_at === null ? 0 : 1)
            ->values();

        return $groups
            ->map(fn (AdmissionFormGroup $group) => [
                'key' => $group->key,
                'label' => $group->label,
                'answers' => ($fields->get($group->id) ?? collect())
                    ->map(fn (AdmissionFormField $field) => $this->row($application, $field, $answers[$field->key]))
                    ->values()
                    ->all(),
            ])
            ->filter(fn (array $group) => $group['answers'] !== [])
            ->values()
            ->all();
    }

    /**
     * @return array{key: string, label: string, value: string|null, document: array{name: string, url: string}|null, isFile: bool}
     */
    private function row(Application $application, AdmissionFormField $field, mixed $answer): array
    {
        $document = $field->type === AdmissionFieldType::File ? $this->document($application, $answer) : null;

        return [
            'key' => $field->key,
            'label' => $field->label,
            'value' => $document === null ? $this->text($application, $field->type, $answer) : null,
            'document' => $document,
            // A file question, whether or not a file came: the student's Documents tab lists every one.
            'isFile' => $field->type === AdmissionFieldType::File,
        ];
    }

    /**
     * One answer as words, as the history keeps it: a file by its name,
     * everything else as text() reads it. Null means nothing was given.
     */
    public function describe(Application $application, AdmissionFormField $field, mixed $answer): ?string
    {
        if ($field->type !== AdmissionFieldType::File) {
            return $this->text($application, $field->type, $answer);
        }

        $id = is_array($answer) ? ($answer['document_id'] ?? null) : null;

        return $id === null ? null : ApplicationDocument::query()->find($id)?->original_name;
    }

    /**
     * The answer as words. Choices the school's setup supplies are stored
     * by id and are named here; null means nothing was given.
     */
    private function text(Application $application, AdmissionFieldType $type, mixed $answer): ?string
    {
        if ($answer === null || $answer === '' || $answer === []) {
            return null;
        }

        return match ($type) {
            AdmissionFieldType::SchoolYear => $application->schoolYear->name,
            AdmissionFieldType::GradeLevel => GradeLevel::query()->find($answer)?->name,
            AdmissionFieldType::LevelCategory => LevelCategory::query()->find($answer)?->name,
            AdmissionFieldType::StudentCategory => StudentCategory::tryFrom((string) $answer)?->label(),
            AdmissionFieldType::Date => $this->date((string) $answer),
            AdmissionFieldType::Address => is_array($answer) ? $this->address($answer) : null,
            AdmissionFieldType::File => null,
            default => match (true) {
                is_bool($answer) => $answer ? 'Yes' : 'No',
                is_array($answer) => implode(', ', array_map('strval', $answer)),
                default => (string) $answer,
            },
        };
    }

    private function date(string $answer): string
    {
        try {
            return Carbon::parse($answer)->format('F j, Y');
        } catch (\Throwable) {
            return $answer;
        }
    }

    /**
     * Street first, region last, as an address is written here.
     *
     * @param  array<string, mixed>  $answer
     */
    private function address(array $answer): string
    {
        return collect([
            $answer['street'] ?? null,
            $answer['barangay']['name'] ?? null,
            $answer['city']['name'] ?? null,
            $answer['province']['name'] ?? null,
            $answer['region']['name'] ?? null,
        ])
            ->filter(fn ($part) => is_string($part) && trim($part) !== '')
            ->implode(', ');
    }

    /**
     * The file this answer attached, opened through a link made fresh on
     * the click (see ApplicationDocumentController), or null for none.
     *
     * @return array{name: string, url: string}|null
     */
    private function document(Application $application, mixed $answer): ?array
    {
        $id = is_array($answer) ? ($answer['document_id'] ?? null) : null;
        $document = $id === null ? null : $application->documents->firstWhere('id', $id);

        return $document === null ? null : [
            'name' => $document->original_name,
            'url' => route('school.applicants.document', [$application, $document]),
        ];
    }
}
