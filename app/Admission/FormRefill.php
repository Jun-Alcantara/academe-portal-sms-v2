<?php

namespace App\Admission;

use App\Enums\AdmissionFieldType;
use App\Models\AdmissionFormField;
use App\Models\Application;
use Illuminate\Support\Collection;

/**
 * An application's answers turned back into what the public form sends, so
 * the form can open filled in for a family making changes.
 *
 * Stored answers are kept for reading (an address with each place's name, a
 * file as which document it is), while the form sends codes and tokens.
 * Only questions still on the form come back; an answer to a question the
 * school has since removed stays on the application but is not asked again.
 */
class FormRefill
{
    /**
     * @param  Collection<string, AdmissionFormField>  $fields  the school's form as it is now
     * @return array<string, mixed>
     */
    public function answers(Application $application, Collection $fields): array
    {
        $refilled = [];

        foreach ($fields as $key => $field) {
            $stored = $application->answers[$key] ?? null;
            $answer = $field->type === AdmissionFieldType::SchoolYear
                ? (string) $application->school_year_id
                : $this->answer($application, $field, $stored);

            if ($answer !== null) {
                $refilled[$key] = $answer;
            }
        }

        return $refilled;
    }

    private function answer(Application $application, AdmissionFormField $field, mixed $stored): mixed
    {
        if ($stored === null) {
            return null;
        }

        return match ($field->type) {
            AdmissionFieldType::File => $this->file($application, $stored),
            AdmissionFieldType::Address => is_array($stored) ? $this->address($stored) : null,
            AdmissionFieldType::Checkbox => $stored,
            // Ids are compared as text on the page.
            default => is_scalar($stored) ? (string) $stored : $stored,
        };
    }

    /**
     * A file already sent, by the document it is. Sent back as it comes, it
     * keeps that file; the parent can still replace it.
     *
     * @return array{document_id: int, name: string, size: int}|null
     */
    private function file(Application $application, mixed $stored): ?array
    {
        $id = is_array($stored) ? ($stored['document_id'] ?? null) : null;
        $document = $id === null ? null : $application->documents->firstWhere('id', $id);

        return $document === null ? null : [
            'document_id' => $document->id,
            'name' => $document->original_name,
            'size' => $document->size,
        ];
    }

    /**
     * @param  array<string, mixed>  $stored  as Places::resolve() kept it
     * @return array{region: string, province: string, city: string, barangay: string, street: string}
     */
    private function address(array $stored): array
    {
        $code = fn (string $part) => is_array($stored[$part] ?? null) ? (string) ($stored[$part]['code'] ?? '') : '';

        return [
            'region' => $code('region'),
            // A city with no province sits under "Independent cities" on the form.
            'province' => ($stored['province'] ?? null) === null && $code('city') !== '' ? Places::INDEPENDENT : $code('province'),
            'city' => $code('city'),
            'barangay' => $code('barangay'),
            'street' => is_string($stored['street'] ?? null) ? $stored['street'] : '',
        ];
    }
}
