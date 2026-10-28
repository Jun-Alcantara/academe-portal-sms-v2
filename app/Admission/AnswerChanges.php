<?php

namespace App\Admission;

use App\Enums\AdmissionFieldType;
use App\Models\AdmissionFormField;
use App\Models\Application;
use App\Models\FeeItemOption;
use App\Models\PaymentPlan;

/**
 * What a family changed when they sent an application back: each answer
 * that reads differently, before and after, in words.
 *
 * Kept as words at the time, not as ids, so the history still reads right
 * after a grade level is renamed or a question removed. Compared as words
 * too, so an id sent as text one time and as a number the next is not a
 * change. A file is changed when it is another file, even with the same name.
 */
class AnswerChanges
{
    public function __construct(private readonly AnswerSheet $sheet) {}

    /**
     * @param  Application  $before  as it stood, not yet saved with the changes
     * @param  array<string, mixed>  $answers  the answers about to be kept
     * @param  array<int, int>|null  $sizes
     * @return list<array{label: string, before: string|null, after: string|null}>
     */
    public function between(Application $before, array $answers, ?int $paymentPlanId, ?array $sizes): array
    {
        $old = $before->answers ?? [];
        $keys = array_values(array_unique([...array_keys($old), ...array_keys($answers)]));
        $fields = AdmissionFormField::query()->whereIn('key', $keys)->orderBy('position')->orderBy('id')->get();

        $changes = [];

        foreach ($fields as $field) {
            $was = $old[$field->key] ?? null;
            $now = $answers[$field->key] ?? null;
            $wasText = $this->sheet->describe($before, $field, $was);
            $nowText = $this->sheet->describe($before, $field, $now);

            if ($wasText !== $nowText || $this->otherFile($field, $was, $now)) {
                $changes[] = ['label' => $field->label, 'before' => $wasText, 'after' => $nowText];
            }
        }

        if ($before->payment_plan_id !== $paymentPlanId) {
            $changes[] = ['label' => 'Payment plan', 'before' => $this->plan($before->payment_plan_id), 'after' => $this->plan($paymentPlanId)];
        }

        if ($this->sizes($before->sizes) !== $this->sizes($sizes)) {
            $changes[] = ['label' => 'Sizes', 'before' => $this->sizes($before->sizes), 'after' => $this->sizes($sizes)];
        }

        return $changes;
    }

    private function otherFile(AdmissionFormField $field, mixed $was, mixed $now): bool
    {
        $id = fn (mixed $answer) => is_array($answer) ? ($answer['document_id'] ?? null) : null;

        return $field->type === AdmissionFieldType::File && $id($was) !== $id($now);
    }

    private function plan(?int $id): ?string
    {
        return $id === null ? null : PaymentPlan::query()->find($id)?->name;
    }

    /**
     * "Uniform: Medium, PE shirt: Small", by the thing's name.
     *
     * @param  array<int|string, int|string>|null  $sizes  fee item id to size id
     */
    private function sizes(?array $sizes): ?string
    {
        if ($sizes === null || $sizes === []) {
            return null;
        }

        return FeeItemOption::query()->whereKey(array_values($sizes))->with('feeItem')->get()
            ->sortBy(fn (FeeItemOption $option) => $option->feeItem->name)
            ->map(fn (FeeItemOption $option) => "{$option->feeItem->name}: {$option->name}")
            ->implode(', ');
    }
}
