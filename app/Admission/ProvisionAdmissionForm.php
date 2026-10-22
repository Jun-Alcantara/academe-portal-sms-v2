<?php

namespace App\Admission;

use App\Models\School;
use Illuminate\Support\Facades\DB;

/**
 * Gives a school its own copy of the default admission form, once.
 *
 * Called when a school finishes setup, and again whenever the form is read,
 * so a school that opened before admission existed gets its copy the first
 * time anyone looks rather than needing a migration that knows the form.
 * Safe to call any number of times: a school that already has a form keeps
 * it untouched.
 */
class ProvisionAdmissionForm
{
    public function provision(School $school): void
    {
        if ($school->admissionFormGroups()->exists()) {
            return;
        }

        DB::transaction(function () use ($school) {
            // Two first visits at once must not give the school two forms.
            School::query()->whereKey($school->id)->lockForUpdate()->firstOrFail();

            if ($school->admissionFormGroups()->exists()) {
                return;
            }

            foreach (DefaultAdmissionForm::groups() as $groupPosition => $groupDefinition) {
                $group = $school->admissionFormGroups()->create([
                    'key' => $groupDefinition['key'],
                    'label' => $groupDefinition['label'],
                    'position' => $groupPosition,
                ]);

                foreach ($groupDefinition['fields'] as $position => $field) {
                    $isSystem = $field['system'] ?? false;

                    $group->fields()->create([
                        'school_id' => $school->id,
                        'key' => $field['key'],
                        'label' => $field['label'],
                        'type' => $field['type'],
                        'options' => $field['options'] ?? null,
                        'width' => $field['width'] ?? 'half',
                        'position' => $position,
                        'is_system' => $isSystem,
                        'is_required' => $isSystem,
                        'is_enabled' => true,
                    ]);
                }
            }
        });
    }
}
