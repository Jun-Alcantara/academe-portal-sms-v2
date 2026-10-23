<?php

namespace App\Admission;

use App\Models\AdmissionFormGroup;
use App\Models\School;
use Illuminate\Support\Facades\DB;

/**
 * Gives a school its own copy of the default admission form, once, and any
 * standard group added to the default form since.
 *
 * Called when a school finishes setup, and again whenever the form is read,
 * so a school that opened before admission existed gets its copy the first
 * time anyone looks rather than needing a migration that knows the form.
 * Safe to call any number of times: a school that already has a group
 * keeps it untouched, however it has changed it.
 *
 * A standard group the default form gained later (such as Documents) is
 * added at the end of the school's form, with its questions as the default
 * form has them.
 */
class ProvisionAdmissionForm
{
    public function provision(School $school): void
    {
        if ($this->missingGroups($school) === []) {
            return;
        }

        DB::transaction(function () use ($school) {
            // Two first visits at once must not give the school two forms.
            School::query()->whereKey($school->id)->lockForUpdate()->firstOrFail();

            $position = (int) $school->admissionFormGroups()->max('position') + 1;
            $isFirst = ! $school->admissionFormGroups()->exists();

            foreach ($this->missingGroups($school) as $groupPosition => $groupDefinition) {
                $this->createGroup($school, $groupDefinition, $isFirst ? $groupPosition : $position++);
            }
        });
    }

    /**
     * The default form's groups this school has never had.
     *
     * @return array<int, array<string, mixed>>
     */
    private function missingGroups(School $school): array
    {
        // Removed groups count as had: only one the school added can be removed, and it is not standard.
        $had = AdmissionFormGroup::query()->withoutGlobalScopes()
            ->where('school_id', $school->id)
            ->pluck('key')
            ->flip();

        return array_filter(
            DefaultAdmissionForm::groups(),
            fn (array $group) => ! $had->has($group['key']),
        );
    }

    /**
     * @param  array<string, mixed>  $groupDefinition
     */
    private function createGroup(School $school, array $groupDefinition, int $position): void
    {
        $group = $school->admissionFormGroups()->create([
            'key' => $groupDefinition['key'],
            'label' => $groupDefinition['label'],
            'position' => $position,
        ]);

        foreach ($groupDefinition['fields'] as $fieldPosition => $field) {
            $isSystem = $field['system'] ?? false;

            $group->fields()->create([
                'school_id' => $school->id,
                'key' => $field['key'],
                'label' => $field['label'],
                'type' => $field['type'],
                'options' => $field['options'] ?? null,
                'width' => $field['width'] ?? 'half',
                'position' => $fieldPosition,
                'is_system' => $isSystem,
                'is_required' => $isSystem,
                'is_enabled' => true,
            ]);
        }
    }
}
