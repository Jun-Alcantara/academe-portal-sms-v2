<?php

namespace App\Admission;

use App\Models\AdmissionFormField;
use App\Models\AdmissionFormGroup;
use App\Models\School;
use Illuminate\Support\Collection;

/**
 * A school's admission form as it stands: its groups and the fields it
 * asks, in order.
 *
 * Both the page and the server's check read it from here, so the two can
 * never disagree about what is asked or required.
 */
class AdmissionForm
{
    public function __construct(private readonly ProvisionAdmissionForm $provisioner) {}

    /**
     * The groups with the fields the form asks. A group left with nothing
     * to ask is left out.
     *
     * @return Collection<int, AdmissionFormGroup>
     */
    public function groups(School $school): Collection
    {
        $this->provisioner->provision($school);

        return $school->admissionFormGroups()->with('fields')->get()
            ->each(fn (AdmissionFormGroup $group) => $group->setRelation(
                'fields',
                $group->fields->filter(fn (AdmissionFormField $field) => $field->isAsked())->values(),
            ))
            ->filter(fn (AdmissionFormGroup $group) => $group->fields->isNotEmpty())
            ->values();
    }

    /**
     * Every field the form asks, keyed by its key.
     *
     * @return Collection<string, AdmissionFormField>
     */
    public function fields(School $school): Collection
    {
        return $this->groups($school)
            ->flatMap(fn (AdmissionFormGroup $group) => $group->fields)
            ->keyBy('key');
    }

    /**
     * The form in the shape the page draws it.
     *
     * @return list<array<string, mixed>>
     */
    public function forPage(School $school): array
    {
        return $this->groups($school)
            ->map(fn (AdmissionFormGroup $group) => [
                'key' => $group->key,
                'label' => $group->label,
                'fields' => $group->fields
                    ->map(fn (AdmissionFormField $field) => [
                        'key' => $field->key,
                        'label' => $field->label,
                        'type' => $field->type->value,
                        'options' => $field->options ?? [],
                        'helpText' => $field->help_text,
                        'width' => $field->width,
                        'required' => $field->mustBeAnswered(),
                        'showIf' => $field->show_if,
                    ])
                    ->values(),
            ])
            ->values()
            ->all();
    }

    /**
     * Whether a field is shown for these answers. A field with a
     * show-only-if rule is hidden until the field it depends on has the
     * value it names; a hidden field is neither required nor kept.
     *
     * The page asks the same question the same way; see showIf in the
     * admission form's script.
     *
     * @param  array<string, mixed>  $answers
     */
    public static function isShown(AdmissionFormField $field, array $answers): bool
    {
        $rule = $field->show_if;

        if (! is_array($rule) || ! isset($rule['field'])) {
            return true;
        }

        $answer = $answers[$rule['field']] ?? null;
        $wanted = (string) ($rule['equals'] ?? '');

        return is_array($answer)
            ? in_array($wanted, array_map('strval', $answer), true)
            : (string) $answer === $wanted;
    }
}
