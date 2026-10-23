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
 *
 * The form also exists as a "picture": every group and every question in
 * it, on or off, in the shape the form builder edits and a draft is kept
 * in. The live form and a draft are drawn for parents the same way, from a
 * picture, so a draft's preview is exactly what saving it would put live.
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
     * The live form, every question on or off, as the builder edits it.
     *
     * @return list<array{key: string, label: string, custom: bool, fields: list<array<string, mixed>>}>
     */
    public function picture(School $school): array
    {
        $this->provisioner->provision($school);

        return $school->admissionFormGroups()->with('fields')->get()
            ->map(fn (AdmissionFormGroup $group) => [
                'key' => $group->key,
                'label' => $group->label,
                'custom' => $group->is_custom,
                'fields' => $group->fields
                    ->map(fn (AdmissionFormField $field) => [
                        'key' => $field->key,
                        'label' => $field->label,
                        'type' => $field->type->value,
                        'options' => $field->options ?? [],
                        'helpText' => $field->help_text ?? '',
                        'width' => $field->width,
                        'required' => $field->mustBeAnswered(),
                        'enabled' => $field->isAsked(),
                        'system' => $field->is_system,
                        'custom' => $field->is_custom,
                        'showIf' => $field->show_if,
                    ])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }

    /**
     * A draft with any standard group it is missing added from the live
     * form, at the end. A draft kept from before a group joined the default
     * form (such as Documents) would otherwise be refused on save for
     * leaving out a group that cannot be removed.
     *
     * @param  list<array<string, mixed>>  $draft
     * @param  list<array<string, mixed>>  $live
     * @return list<array<string, mixed>>
     */
    public static function withLiveGroups(array $draft, array $live): array
    {
        $drafted = array_column($draft, 'key');

        return [
            ...$draft,
            ...array_values(array_filter(
                $live,
                fn (array $group) => ! $group['custom'] && ! in_array($group['key'], $drafted, true),
            )),
        ];
    }

    /**
     * The live form in the shape the public page draws it.
     *
     * @return list<array<string, mixed>>
     */
    public function forPage(School $school): array
    {
        return self::pageFrom($this->picture($school));
    }

    /**
     * Any picture, live or draft, in the shape the public page draws it:
     * only the questions that are on, and only the groups left with one.
     *
     * @param  list<array<string, mixed>>  $picture
     * @return list<array<string, mixed>>
     */
    public static function pageFrom(array $picture): array
    {
        return collect($picture)
            ->map(fn (array $group) => [
                'key' => $group['key'],
                'label' => $group['label'],
                'fields' => collect($group['fields'])
                    ->filter(fn (array $field) => $field['enabled'] || $field['system'])
                    ->map(fn (array $field) => [
                        'key' => $field['key'],
                        'label' => $field['label'],
                        'type' => $field['type'],
                        'options' => $field['options'],
                        'helpText' => $field['helpText'] === '' ? null : $field['helpText'],
                        'width' => $field['width'],
                        'required' => $field['required'] || $field['system'],
                        'showIf' => $field['showIf'],
                    ])
                    ->values()
                    ->all(),
            ])
            ->filter(fn (array $group) => $group['fields'] !== [])
            ->values()
            ->all();
    }

    /**
     * Whether a field is shown for these answers. A field with a
     * show-only-if rule is hidden until the field it depends on has the
     * value it names; a hidden field is neither required nor kept.
     *
     * A rule that depends on a field the form does not ask can never be
     * met, so it is ignored and the field shows as if it had none.
     *
     * The page asks the same question the same way; see isShown in the
     * admission form's types.
     *
     * @param  array<string, mixed>  $answers
     * @param  Collection<string, AdmissionFormField>  $asked  every field the form asks, by key
     */
    public static function isShown(AdmissionFormField $field, array $answers, Collection $asked): bool
    {
        $rule = $field->show_if;

        if (! is_array($rule) || ! isset($rule['field']) || ! $asked->has($rule['field'])) {
            return true;
        }

        $answer = $answers[$rule['field']] ?? null;
        $wanted = (string) ($rule['equals'] ?? '');

        return is_array($answer)
            ? in_array($wanted, array_map('strval', $answer), true)
            : (string) $answer === $wanted;
    }
}
