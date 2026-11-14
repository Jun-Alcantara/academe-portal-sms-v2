<?php

namespace App\Http\Requests\School\Fees;

use App\Models\PaymentPlan;
use App\Tenancy\CurrentSchool;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SavePaymentPlansRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The payment plans the screen has changed, not the whole list.
     *
     * Every plan needs at least one payment, and every payment needs a
     * name: a way to pay that splits into nothing is not a way to pay,
     * and a payment with no name could never be given a due date anyone
     * could read.
     *
     * Each payment's due date is for the school year sent beside the plans,
     * and is nullable on purpose: a year whose dates are not all filled in
     * is unfinished, not wrong, and a date typed by mistake has to be
     * clearable. A school with no school year yet sends no year, and no
     * date is written.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'school_year_id' => ['nullable', 'integer'],
            'plans' => ['present', 'array'],
            'plans.*.id' => ['present', 'nullable', 'integer'],
            'plans.*.name' => ['required', 'string', 'max:255'],
            'plans.*.payments' => ['required', 'array', 'min:1'],
            'plans.*.payments.*.id' => ['present', 'nullable', 'integer'],
            'plans.*.payments.*.name' => ['required', 'string', 'max:255'],
            'plans.*.payments.*.due_on' => ['nullable', 'date'],
        ];
    }

    /**
     * Two payment plans at one school cannot share a name, and neither can
     * two payments inside one plan. "Q1" twice is two due dates nobody
     * can tell apart.
     *
     * Checked against the other plans in this same save and against the
     * ones already stored that this save does not touch. Hidden plans are
     * left out: one is kept only so the students already on it still read,
     * and it must not hold its name against a school that wants it again.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $plans = $this->input('plans', []);

            if (! is_array($plans)) {
                return;
            }

            $untouched = $this->namesNotBeingSaved($plans);
            $seen = [];

            foreach ($plans as $index => $plan) {
                $name = mb_strtolower(trim((string) ($plan['name'] ?? '')));

                if ($name !== '') {
                    if (isset($seen[$name]) || in_array($name, $untouched, true)) {
                        $validator->errors()->add(
                            "plans.{$index}.name",
                            'Your school already has a payment plan with this name.',
                        );
                    }

                    $seen[$name] = true;
                }

                $this->checkPaymentNames($validator, $index, $plan['payments'] ?? []);
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'plans.*.name.required' => 'Give every payment plan a name.',
            'plans.*.payments.required' => 'Add at least one payment to this plan.',
            'plans.*.payments.min' => 'Add at least one payment to this plan.',
            'plans.*.payments.*.name.required' => 'Give every payment a name.',
            'plans.*.payments.*.due_on.date' => 'That does not read as a date.',
        ];
    }

    /**
     * @param  mixed  $payments
     */
    private function checkPaymentNames(Validator $validator, int|string $plan, $payments): void
    {
        if (! is_array($payments)) {
            return;
        }

        $seen = [];

        foreach ($payments as $index => $payment) {
            $name = mb_strtolower(trim((string) ($payment['name'] ?? '')));

            if ($name === '') {
                continue;
            }

            if (isset($seen[$name])) {
                $validator->errors()->add(
                    "plans.{$plan}.payments.{$index}.name",
                    'This plan already has a payment with this name.',
                );
            }

            $seen[$name] = true;
        }
    }

    /**
     * The names already in use by plans this save leaves alone.
     *
     * @param  array<int, mixed>  $plans
     * @return list<string>
     */
    private function namesNotBeingSaved(array $plans): array
    {
        $beingSaved = collect($plans)->pluck('id')->filter()->all();

        return app(CurrentSchool::class)->getOrFail()
            ->paymentPlans()
            ->inUse()
            ->when($beingSaved !== [], fn ($query) => $query->whereKeyNot($beingSaved))
            ->get()
            ->map(fn (PaymentPlan $plan) => mb_strtolower(trim($plan->name)))
            ->all();
    }
}
