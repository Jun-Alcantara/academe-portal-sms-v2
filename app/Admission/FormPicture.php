<?php

namespace App\Admission;

use App\Enums\AdmissionFieldType;
use App\Enums\StudentCategory;
use App\Models\AdmissionFormField;
use App\Models\AdmissionFormGroup;
use App\Models\School;
use Illuminate\Support\Collection;

/**
 * The rules a picture of the admission form has to keep, whether it is
 * being saved live or as a draft, and the tidy shape it is kept in.
 *
 * The builder sends the whole form. What it may change is narrower than
 * what it sends:
 * - "Applying for" (DefaultAdmissionForm::LOCKED_GROUP) is sent back exactly
 *   as it is: first, with the same name and the same questions, worded and
 *   set out the same, in the same order. The system runs on those four.
 * - The other standard groups stay, though they can be renamed and reordered. A
 *   group the school added can be removed, with its questions, by leaving
 *   it out. A new group carries a key the browser made up ("group_" and
 *   twelve letters or digits) that the school has never used.
 * - Every question stays in its group, and keeps its type.
 * - A system question stays on and required, and keeps its choices.
 * - A question from the default form can be turned off, never removed. A
 *   question the school added can be removed by leaving it out.
 * - A new question carries a key the browser made up ("custom_" and twelve
 *   letters or digits) that the school has never used, so a rule pointing
 *   at it can be written before it is saved, and no old answer ever
 *   attaches to it.
 * - A show-only-if rule points at another question with choices, and at
 *   one of those choices.
 */
class FormPicture
{
    /** The kinds of question a school can add. */
    public const ADDABLE_TYPES = ['text', 'select', 'checkbox', 'radio', 'address', 'file'];

    public const NEW_KEY = '/^custom_[a-z0-9]{12}$/';

    public const NEW_GROUP_KEY = '/^group_[a-z0-9]{12}$/';

    /** The kinds of question a show-only-if rule can depend on. */
    private const RULE_TARGETS = ['select', 'radio', 'checkbox', 'student_category'];

    public function __construct(private readonly AdmissionForm $form) {}

    /**
     * A short fingerprint of the live form and the draft, so a builder
     * left open while either changed elsewhere is refused rather than
     * undoing that change.
     */
    public function version(School $school): string
    {
        return sha1(json_encode([
            $this->form->picture($school),
            $school->admissionFormDraft()->value('updated_at'),
        ]));
    }

    /**
     * Everything wrong with a picture, as error key => message. Empty when
     * it can be saved.
     *
     * @param  list<array<string, mixed>>  $groups
     * @return array<string, string>
     */
    public function problems(School $school, array $groups): array
    {
        $problems = [];
        $live = $this->liveFields($school);
        $everUsed = $school->admissionFormFields()->pluck('key')->flip();
        $groupProblems = $this->groupProblems($school, $groups);

        if ($groupProblems !== []) {
            return $groupProblems;
        }

        $posted = collect($groups)->flatMap(fn (array $group) => collect($group['fields'])
            ->map(fn (array $field) => $field + ['group' => $group['key']]))
            ->keyBy('key');

        foreach ($groups as $g => $group) {
            foreach ($group['fields'] as $f => $field) {
                $at = "groups.{$g}.fields.{$f}";
                $existing = $live->get($field['key']);

                $problem = $existing === null
                    ? $this->newFieldProblem($field, $everUsed)
                    : $this->existingFieldProblem($field, $existing, $group['key']);

                $problem ??= $this->ruleProblem($field, $posted);

                if ($problem !== null) {
                    $problems[$problem[0] === '' ? $at : "{$at}.{$problem[0]}"] = $problem[1];
                }
            }
        }

        foreach ($live as $key => $field) {
            // A question of a group the school removed goes with it; groupProblems has checked that group may go.
            if (! $field->is_custom && ! $posted->has($key) && ! $field->group->is_custom) {
                $problems['form'] = "\"{$field->label}\" is part of the standard form. Turn it off instead of removing it.";
            }
        }

        return $problems;
    }

    /**
     * The picture as it is kept: trimmed, with the system and custom marks
     * taken from the live form rather than from what was sent.
     *
     * @param  list<array<string, mixed>>  $groups
     * @return list<array<string, mixed>>
     */
    public function tidy(School $school, array $groups): array
    {
        $live = $this->liveFields($school);
        $liveGroups = $school->admissionFormGroups()->get()->keyBy('key');

        return collect($groups)->map(fn (array $group) => [
            'key' => $group['key'],
            'label' => trim((string) $group['label']),
            'custom' => $liveGroups->get($group['key'])?->is_custom ?? true,
            'fields' => collect($group['fields'])->map(function (array $field) use ($live) {
                $existing = $live->get($field['key']);
                $system = $existing?->is_system ?? false;

                return [
                    'key' => $field['key'],
                    'label' => trim($field['label']),
                    'type' => $existing?->type->value ?? $field['type'],
                    'options' => $system ? ($existing->options ?? []) : $this->options($field['options'] ?? []),
                    'helpText' => trim((string) ($field['helpText'] ?? '')),
                    'width' => $field['width'],
                    'required' => $system || (bool) $field['required'],
                    'enabled' => $system || (bool) $field['enabled'],
                    'system' => $system,
                    'custom' => $existing === null || $existing->is_custom,
                    'showIf' => isset($field['showIf']['field']) ? [
                        'field' => (string) $field['showIf']['field'],
                        'equals' => (string) $field['showIf']['equals'],
                    ] : null,
                ];
            })->values()->all(),
        ])->values()->all();
    }

    /**
     * What is wrong with the groups themselves: a standard group missing,
     * a new group's key not one the browser could have made, or one the
     * school has used before.
     *
     * @param  list<array<string, mixed>>  $groups
     * @return array<string, string>
     */
    private function groupProblems(School $school, array $groups): array
    {
        $live = $school->admissionFormGroups()->get()->keyBy('key');
        $everUsed = AdmissionFormGroup::query()->where('school_id', $school->id)->pluck('key')->flip();
        $posted = collect($groups)->pluck('key');

        foreach ($live as $key => $group) {
            if (! $group->is_custom && ! $posted->contains($key)) {
                return ['form' => "\"{$group->label}\" is part of the standard form and cannot be removed."];
            }
        }

        if ($live->has(DefaultAdmissionForm::LOCKED_GROUP) && ! $this->lockedGroupKept($school, $groups)) {
            return ['form' => '"Applying for" is what the system runs on, so it cannot be changed. Reload the page and make your change again.'];
        }

        foreach ($groups as $g => $group) {
            if (! $live->has($group['key']) && (! preg_match(self::NEW_GROUP_KEY, (string) $group['key']) || $everUsed->has($group['key']))) {
                return ['form' => 'This page is out of date. Reload it and make your change again.'];
            }
        }

        return [];
    }

    /**
     * Whether "Applying for" came back first and exactly as it is live: its
     * name, and each question's key, wording, help text, width and rule, in
     * order. Anything else the builder could not have sent.
     *
     * @param  list<array<string, mixed>>  $groups
     */
    private function lockedGroupKept(School $school, array $groups): bool
    {
        $live = collect($this->form->picture($school))->firstWhere('key', DefaultAdmissionForm::LOCKED_GROUP);
        $sent = $groups[0] ?? null;

        $shape = fn (array $fields) => collect($fields)
            ->map(fn (array $field) => [
                (string) $field['key'],
                trim((string) ($field['label'] ?? '')),
                trim((string) ($field['helpText'] ?? '')),
                (string) ($field['width'] ?? ''),
                isset($field['showIf']['field']) ? [(string) $field['showIf']['field'], (string) ($field['showIf']['equals'] ?? '')] : null,
            ])
            ->all();

        return $sent !== null
            && $sent['key'] === DefaultAdmissionForm::LOCKED_GROUP
            && trim((string) $sent['label']) === $live['label']
            && $shape($sent['fields']) === $shape($live['fields']);
    }

    /**
     * @return Collection<string, AdmissionFormField>
     */
    private function liveFields(School $school): Collection
    {
        return $school->admissionFormFields()->whereNull('removed_at')->with('group')->get()->keyBy('key');
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  Collection<string, int>  $everUsed
     * @return array{0: string, 1: string}|null
     */
    private function newFieldProblem(array $field, Collection $everUsed): ?array
    {
        if (! preg_match(self::NEW_KEY, (string) $field['key']) || $everUsed->has($field['key'])) {
            return ['', 'This page is out of date. Reload it and make your change again.'];
        }

        if (! in_array($field['type'], self::ADDABLE_TYPES, true)) {
            return ['type', 'Choose what kind of answer this question takes.'];
        }

        if (in_array($field['type'], ['select', 'radio'], true) && $this->options($field['options'] ?? []) === []) {
            return ['options', 'Give at least one choice, separated by commas.'];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array{0: string, 1: string}|null
     */
    private function existingFieldProblem(array $field, AdmissionFormField $existing, string $groupKey): ?array
    {
        if ($existing->group->key !== $groupKey || $field['type'] !== $existing->type->value) {
            return ['', 'This page is out of date. Reload it and make your change again.'];
        }

        if ($existing->is_system && (! $field['enabled'] || ! $field['required'])) {
            return ['', "\"{$existing->label}\" is always asked and always required."];
        }

        if (in_array($existing->type->value, ['select', 'radio'], true) && ! $existing->is_system && $this->options($field['options'] ?? []) === []) {
            return ['options', 'Give at least one choice, separated by commas.'];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  Collection<string, array<string, mixed>>  $posted
     * @return array{0: string, 1: string}|null
     */
    private function ruleProblem(array $field, Collection $posted): ?array
    {
        if (! isset($field['showIf']['field'])) {
            return null;
        }

        $target = $posted->get($field['showIf']['field']);

        if ($target === null || $target['key'] === $field['key'] || ! in_array($target['type'], self::RULE_TARGETS, true)) {
            return ['showIf', 'Choose a question with choices for this one to depend on.'];
        }

        $choices = $target['type'] === AdmissionFieldType::StudentCategory->value
            ? array_column(StudentCategory::options(), 'value')
            : $this->options($target['options'] ?? []);

        if (! in_array((string) ($field['showIf']['equals'] ?? ''), $choices, true)) {
            return ['showIf', 'Choose one of that question\'s choices.'];
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $options
     * @return list<string>
     */
    private function options(array $options): array
    {
        return collect($options)
            ->map(fn ($option) => trim((string) $option))
            ->filter(fn (string $option) => $option !== '')
            ->unique()
            ->values()
            ->all();
    }
}
