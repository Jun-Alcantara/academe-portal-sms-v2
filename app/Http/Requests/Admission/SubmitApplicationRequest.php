<?php

namespace App\Http\Requests\Admission;

use App\Admission\AdmissionForm;
use App\Admission\AdmissionOffer;
use App\Admission\Places;
use App\Enums\AdmissionFieldType;
use App\Enums\StudentCategory;
use App\Models\AdmissionFormField;
use App\Models\ApplicationDocument;
use App\Models\GradeLevel;
use App\Models\School;
use App\Models\SchoolYear;
use App\Tenancy\CurrentSchool;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A parent's application, checked against the school's own form.
 *
 * Nothing here is a fixed list of fields. The rules are built from the
 * school's form as it stands, so a field the school has turned off is not
 * asked and one it has made required is, and what the page offers for the
 * year, level, grade level and plan is exactly what this accepts. See
 * AdmissionForm and AdmissionOffer.
 *
 * The school is the one whose address this is, never anything in the body.
 */
class SubmitApplicationRequest extends FormRequest
{
    /** Where a refusal that is about the whole form, not one field, is put. */
    public const FORM_ERROR = 'form';

    public const CLOSED = 'Admission for that school year has closed. Reload the page to see what is open now.';

    public const TOO_MANY = 'Too many applications have been sent from here in the last hour. Please try again later.';

    /** Applications that may go through per hour from one place. Failed sends do not count. */
    public const SENT_PER_HOUR = 10;

    /** @var Collection<string, AdmissionFormField>|null */
    private ?Collection $fields = null;

    /** @var array<int, array{level: GradeLevel, planIds: list<int>}>|null */
    private ?array $offered = null;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'answers' => ['required', 'array'],
        ];

        foreach ($this->shownFields() as $field) {
            foreach ($this->rulesFor($field) as $name => $fieldRules) {
                $rules[$name] = $fieldRules;
            }
        }

        // A school with privacy text takes no application until the parent says they have read it.
        if ($this->school()->admission_privacy_text !== null) {
            $rules['privacy_accepted'] = ['accepted'];
        }

        if ($this->school()->admission_parents_pick_plan) {
            $rules['payment_plan_id'] = ['required', 'integer', Rule::in($this->planIds())];
            // Which sizes each thing needs depends on the grade level; checked in after().
            $rules['sizes'] = ['nullable', 'array'];
        }

        return $rules;
    }

    /**
     * The checks that need more than one answer: the year is still open,
     * and the address leads from region to barangay.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->countsAsSent() && RateLimiter::tooManyAttempts($this->sentKey(), self::SENT_PER_HOUR)) {
                    $validator->errors()->add(self::FORM_ERROR, self::TOO_MANY);
                }
            },
            function (Validator $validator) {
                if ($this->chosenYear() === null) {
                    $validator->errors()->add(self::FORM_ERROR, $this->closedMessage());
                }
            },
            function (Validator $validator) {
                $picked = $this->pickedSizes();

                foreach ($this->sizesAsked() as $feeItemId => $item) {
                    if (! in_array($picked[$feeItemId], $item['optionIds'], true)) {
                        $validator->errors()->add("sizes.{$feeItemId}", "Choose a size of {$item['name']}.");
                    }
                }
            },
            function (Validator $validator) {
                foreach ($this->shownFields() as $field) {
                    if ($field->type !== AdmissionFieldType::Address) {
                        continue;
                    }

                    $answer = $this->answer($field->key);

                    if (! $this->hasAddress($answer)) {
                        if ($field->mustBeAnswered()) {
                            $validator->errors()->add("answers.{$field->key}", "Give the {$field->label}.");
                        }

                        continue;
                    }

                    if (app(Places::class)->resolve($answer) === null) {
                        $validator->errors()->add("answers.{$field->key}", 'Choose the region, province, city or municipality, and barangay, each from the list.');
                    }
                }
            },
            function (Validator $validator) {
                foreach ($this->shownFields() as $field) {
                    if ($field->type !== AdmissionFieldType::File) {
                        continue;
                    }

                    $problem = $this->fileProblem($field);

                    if ($problem !== null) {
                        $validator->errors()->add("answers.{$field->key}", $problem);
                    }
                }
            },
        ];
    }

    /**
     * What is wrong with the file answer to one question, if anything: a
     * required file missing, or one no longer held for this form.
     */
    protected function fileProblem(AdmissionFormField $field): ?string
    {
        $token = self::tokenOf($this->answer($field->key));

        if ($token === null) {
            return $field->mustBeAnswered() ? "Attach the {$field->label}." : null;
        }

        $held = ApplicationDocument::query()->held()
            ->where('token', $token)
            ->where('field_key', $field->key)
            ->exists();

        return $held ? null : 'This file has expired. Attach it again.';
    }

    /** Whether this send counts towards the hourly limit on applications that go through. */
    protected function countsAsSent(): bool
    {
        return true;
    }

    /** What the parent is told when the school year chosen cannot be applied to. */
    protected function closedMessage(): string
    {
        return self::CLOSED;
    }

    /**
     * The token of an attached file, or null when nothing is attached.
     */
    public static function tokenOf(mixed $answer): ?string
    {
        $token = is_array($answer) ? ($answer['token'] ?? null) : null;

        return is_string($token) && $token !== '' ? $token : null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return $this->shownFields()
            ->mapWithKeys(fn (AdmissionFormField $field) => ["answers.{$field->key}" => $field->label])
            ->put('payment_plan_id', 'payment plan')
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_plan_id.required' => 'Choose a payment plan.',
            'privacy_accepted.accepted' => 'Tick the box to say you have read and agree to the privacy notice.',
            'payment_plan_id.in' => 'Choose one of the payment plans shown.',
            'answers.birthdate.before_or_equal' => 'The :attribute cannot be in the future.',
        ];
    }

    /**
     * The fields shown for the answers given. A field hidden by a
     * show-only-if rule is neither required nor kept.
     *
     * @return Collection<string, AdmissionFormField>
     */
    public function shownFields(): Collection
    {
        $this->fields ??= app(AdmissionForm::class)->fields($this->school());
        $answers = (array) $this->input('answers', []);

        return $this->fields->filter(fn (AdmissionFormField $field) => AdmissionForm::isShown($field, $answers, $this->fields));
    }

    /**
     * The school year chosen, if it is one taking applications.
     */
    public function chosenYear(): ?SchoolYear
    {
        $id = $this->answerOfType(AdmissionFieldType::SchoolYear);

        return is_numeric($id)
            ? app(AdmissionOffer::class)->years($this->school())->firstWhere('id', (int) $id)
            : null;
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    private function rulesFor(AdmissionFormField $field): array
    {
        $name = "answers.{$field->key}";
        $presence = $field->mustBeAnswered() ? 'required' : 'nullable';

        return match ($field->type) {
            AdmissionFieldType::Text => [$name => [$presence, 'string', 'max:255']],
            AdmissionFieldType::Email => [$name => [$presence, 'string', 'email', 'max:255']],
            AdmissionFieldType::Date => [$name => [$presence, 'date_format:Y-m-d', ...($field->key === 'birthdate' ? ['before_or_equal:today'] : [])]],
            AdmissionFieldType::Select, AdmissionFieldType::Radio => [$name => [$presence, 'string', Rule::in($field->options ?? [])]],
            AdmissionFieldType::Checkbox => ($field->options ?? []) === []
                ? [$name => [$field->mustBeAnswered() ? 'accepted' : 'nullable', 'boolean']]
                : [$name => [$presence, 'array'], "{$name}.*" => ['string', Rule::in($field->options)]],
            AdmissionFieldType::Address => [
                $name => [$presence, 'array'],
                // Each place is checked against the PSA's list in after().
                "{$name}.region" => ['nullable', 'string', 'max:20'],
                "{$name}.province" => ['nullable', 'string', 'max:20'],
                "{$name}.city" => ['nullable', 'string', 'max:20'],
                "{$name}.barangay" => ['nullable', 'string', 'max:20'],
                "{$name}.street" => [$field->mustBeAnswered() ? 'required' : 'nullable', 'string', 'max:255'],
            ],
            // Whether it is attached, and held for this question, is checked in after().
            AdmissionFieldType::File => [$name => ['nullable', 'array'], "{$name}.token" => ['nullable', 'string', 'size:40']],
            AdmissionFieldType::SchoolYear => [$name => ['required', 'integer']],
            AdmissionFieldType::LevelCategory => [$name => ['required', 'integer', Rule::in($this->levelCategoryIds())]],
            AdmissionFieldType::GradeLevel => [$name => ['required', 'integer', Rule::in($this->gradeLevelIds())]],
            AdmissionFieldType::StudentCategory => [$name => ['required', Rule::enum(StudentCategory::class)]],
        };
    }

    /**
     * What the chosen year offers, by grade level. Empty for a year not
     * taking applications, so nothing under it can pass.
     *
     * @return array<int, array{level: GradeLevel, planIds: list<int>}>
     */
    private function offered(): array
    {
        if ($this->offered !== null) {
            return $this->offered;
        }

        $year = $this->chosenYear();

        return $this->offered = $year === null
            ? []
            : app(AdmissionOffer::class)->gradeLevels($this->school(), $year);
    }

    /** @return list<int> */
    private function levelCategoryIds(): array
    {
        return collect($this->offered())
            ->map(fn (array $offer) => (int) $offer['level']->level_category_id)
            ->unique()
            ->values()
            ->all();
    }

    /** @return list<int> the grade levels offered under the level chosen */
    private function gradeLevelIds(): array
    {
        $category = $this->answerOfType(AdmissionFieldType::LevelCategory);

        return collect($this->offered())
            ->filter(fn (array $offer) => is_numeric($category) && (int) $offer['level']->level_category_id === (int) $category)
            ->keys()
            ->all();
    }

    /**
     * The sizes picked, fee item id to size id, for exactly the things the
     * chosen grade level sells in sizes. Empty when the school leaves the
     * plan, and so the sizes, to staff.
     *
     * @return array<int, int>
     */
    public function chosenSizes(): array
    {
        return $this->pickedSizes();
    }

    /**
     * What was sent for each thing sold in sizes, by fee item id. A thing
     * with only one size is not asked on the form, so it takes that size;
     * anything else unanswered is 0, which no size is.
     *
     * @return array<int, int>
     */
    private function pickedSizes(): array
    {
        $sent = (array) $this->input('sizes', []);

        return collect($this->sizesAsked())
            ->map(fn (array $item, int $feeItemId) => count($item['optionIds']) === 1
                ? $item['optionIds'][0]
                : (int) ($sent[$feeItemId] ?? 0))
            ->all();
    }

    /**
     * The things the chosen grade level sells in sizes, when the parent is
     * the one choosing the plan.
     *
     * @return array<int, array{name: string, optionIds: list<int>}>
     */
    private function sizesAsked(): array
    {
        $year = $this->chosenYear();
        $gradeLevel = $this->answerOfType(AdmissionFieldType::GradeLevel);

        if (! $this->school()->admission_parents_pick_plan || $year === null
            || ! is_numeric($gradeLevel) || ! in_array((int) $gradeLevel, $this->gradeLevelIds(), true)) {
            return [];
        }

        return app(AdmissionOffer::class)->sizes($year, (int) $gradeLevel);
    }

    /** @return list<int> the plans offered for the grade level chosen */
    private function planIds(): array
    {
        $gradeLevel = $this->answerOfType(AdmissionFieldType::GradeLevel);

        return is_numeric($gradeLevel) && in_array((int) $gradeLevel, $this->gradeLevelIds(), true)
            ? $this->offered()[(int) $gradeLevel]['planIds']
            : [];
    }

    protected function answerOfType(AdmissionFieldType $type): mixed
    {
        $this->fields ??= app(AdmissionForm::class)->fields($this->school());
        $field = $this->fields->first(fn (AdmissionFormField $field) => $field->type === $type);

        return $field === null ? null : $this->answer($field->key);
    }

    protected function answer(string $key): mixed
    {
        return ((array) $this->input('answers', []))[$key] ?? null;
    }

    private function hasAddress(mixed $answer): bool
    {
        return is_array($answer) && collect(['region', 'province', 'city', 'barangay'])
            ->contains(fn (string $part) => is_string($answer[$part] ?? null) && $answer[$part] !== '');
    }

    /**
     * Counts an application that went through, towards the hourly limit.
     * Called once it is saved, so a parent fixing mistakes is never held up.
     */
    public function countSent(): void
    {
        RateLimiter::hit($this->sentKey(), 3600);
    }

    private function sentKey(): string
    {
        return 'admission-sent:'.$this->school()->id.'|'.$this->ip();
    }

    protected function school(): School
    {
        return app(CurrentSchool::class)->getOrFail();
    }
}
