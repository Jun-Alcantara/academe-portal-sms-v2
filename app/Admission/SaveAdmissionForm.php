<?php

namespace App\Admission;

use App\Models\AdmissionFormField;
use App\Models\AdmissionFormGroup;
use App\Models\School;
use Illuminate\Support\Facades\DB;

/**
 * Puts a picture of the admission form live, and throws any draft away,
 * since what it held has either just gone live or been replaced.
 *
 * Questions and groups are matched by key, so a renamed one keeps its
 * answers. One the school added and has now left out is marked removed
 * rather than deleted: past applications still show its answer under its
 * label. FormPicture has already made sure nothing standard is left out.
 *
 * Records when the form last went live. A form saved without a single
 * change looks no different from one nobody has looked at, and the
 * dashboard's "Getting started" list needs to tell the two apart. A draft
 * is not a save: nothing a parent sees has changed.
 */
class SaveAdmissionForm
{
    /**
     * @param  list<array<string, mixed>>  $picture  already checked and tidied; see FormPicture
     */
    public function save(School $school, array $picture): void
    {
        DB::transaction(function () use ($school, $picture) {
            School::query()->whereKey($school->id)->lockForUpdate()->firstOrFail();

            $groups = $school->admissionFormGroups()->get()->keyBy('key');
            $live = $school->admissionFormFields()->whereNull('removed_at')->get()->keyBy('key');
            $kept = [];
            $keptGroups = [];

            foreach ($picture as $groupPosition => $groupPicture) {
                $group = $groups->get($groupPicture['key']) ?? $school->admissionFormGroups()->create([
                    'key' => $groupPicture['key'],
                    'label' => $groupPicture['label'],
                    'position' => $groupPosition,
                    'is_custom' => true,
                ]);

                /* @var AdmissionFormGroup $group */
                $group->update(['label' => $groupPicture['label'], 'position' => $groupPosition]);
                $keptGroups[] = $group->key;

                foreach ($groupPicture['fields'] as $position => $field) {
                    $attributes = [
                        'label' => $field['label'],
                        'options' => $field['options'] === [] ? null : $field['options'],
                        'help_text' => $field['helpText'] === '' ? null : $field['helpText'],
                        'width' => $field['width'],
                        'position' => $position,
                        'is_required' => $field['required'],
                        'is_enabled' => $field['enabled'],
                        'show_if' => $field['showIf'],
                    ];

                    $existing = $live->get($field['key']);

                    if ($existing === null) {
                        $group->fields()->create($attributes + [
                            'school_id' => $school->id,
                            'key' => $field['key'],
                            'type' => $field['type'],
                            'is_system' => false,
                            'is_custom' => true,
                        ]);
                    } else {
                        $existing->update($attributes);
                    }

                    $kept[] = $field['key'];
                }
            }

            $live->reject(fn (AdmissionFormField $field) => in_array($field->key, $kept, true))
                ->each(fn (AdmissionFormField $field) => $field->update(['removed_at' => now()]));

            // Only a group the school added can be left out; see FormPicture.
            $groups->reject(fn (AdmissionFormGroup $group) => in_array($group->key, $keptGroups, true))
                ->filter(fn (AdmissionFormGroup $group) => $group->is_custom)
                ->each(fn (AdmissionFormGroup $group) => $group->update(['removed_at' => now()]));

            $school->admissionFormDraft()->delete();
            $school->update(['admission_form_saved_at' => now()]);
        });
    }
}
