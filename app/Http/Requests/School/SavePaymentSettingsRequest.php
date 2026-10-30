<?php

namespace App\Http\Requests\School;

use App\Enums\PaymentMode;
use App\Tenancy\CurrentSchool;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Validation\Rule;

class SavePaymentSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * How the school takes payment.
     *
     * The Academe Portal page needs nothing else. The school's own
     * instructions need the instructions, at least one place to send money,
     * and at least one address to tell when a payment comes in. Every place
     * to send money belongs to one of the school's payment categories, which
     * is what the cashier's payments through it are counted under. A QR code
     * is a PNG or JPG of at most 3MB.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /*
         * Everything but the mode is set aside when the Academe Portal page
         * is chosen, so half-filled details from before the switch neither
         * block the save nor reach it.
         */
        $only = 'exclude_unless:mode,'.PaymentMode::Instructions->value;

        return [
            'mode' => ['required', Rule::enum(PaymentMode::class)],
            'instructions' => [$only, 'required', 'string', 'max:5000'],
            'recipients' => [$only, 'required', 'string', 'max:2000'],
            'methods' => [$only, 'required', 'array', 'min:1', 'max:20'],
            'methods.*.id' => [$only, 'nullable', 'integer'],
            'methods.*.name' => [$only, 'required', 'string', 'max:255'],
            'methods.*.category' => [$only, 'required', 'integer', Rule::in($this->categoryIds())],
            'methods.*.account_number' => [$only, 'required', 'string', 'max:255'],
            'methods.*.account_name' => [$only, 'required', 'string', 'max:255'],
            'methods.*.qr' => [$only, 'nullable', 'file', 'mimes:png,jpg,jpeg', 'max:3072'],
            'methods.*.remove_qr' => [$only, 'nullable', 'boolean'],
        ];
    }

    /**
     * Every notification address must be a real one.
     *
     * Checked one by one, because these go into the To line of an email:
     * anything that is not a plain address, a line break smuggled in
     * especially, is refused rather than tidied.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            if (! $this->usesOwnInstructions() || $validator->errors()->has('recipients')) {
                return;
            }

            $emails = $this->recipients();

            if ($emails === []) {
                $validator->errors()->add('recipients', 'Add at least one email address to notify.');

                return;
            }

            foreach ($emails as $email) {
                $check = ValidatorFactory::make(['email' => $email], ['email' => ['email:rfc,strict', 'max:255']]);

                if ($check->fails() || preg_match('/[\r\n,;<>]/', $email) === 1) {
                    $validator->errors()->add('recipients', "\"{$email}\" is not a valid email address.");

                    return;
                }
            }
        }];
    }

    public function usesOwnInstructions(): bool
    {
        return $this->input('mode') === PaymentMode::Instructions->value;
    }

    /**
     * The notification addresses, split on commas, trimmed, without
     * repeats or blanks.
     *
     * @return list<string>
     */
    public function recipients(): array
    {
        $typed = explode(',', (string) $this->input('recipients', ''));

        return array_values(array_unique(array_filter(array_map('trim', $typed), fn (string $email) => $email !== '')));
    }

    /**
     * The categories a method may be given: the school's own on offer but
     * Cash, which needs no method, and any other a saved method already has.
     *
     * @return list<int>
     */
    private function categoryIds(): array
    {
        $school = app(CurrentSchool::class)->getOrFail();

        return $school->paymentCategories()
            ->where(fn ($query) => $query
                ->where(fn ($offered) => $offered->whereNull('hidden_at')->where('is_cash', false))
                ->orWhereIn('id', $school->paymentInstructionMethods()->whereNotNull('payment_category_id')->select('payment_category_id')))
            ->pluck('id')
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'instructions.required' => 'Write the instructions families should follow.',
            'recipients.required' => 'Add at least one email address to notify.',
            'methods.required' => 'Add at least one payment method.',
            'methods.min' => 'Add at least one payment method.',
            'methods.*.name.required' => 'Give this payment method a name.',
            'methods.*.category.required' => 'Pick the category this payment method belongs to.',
            'methods.*.account_number.required' => 'Add the account number.',
            'methods.*.account_name.required' => 'Add the account name.',
            'methods.*.qr.mimes' => 'The QR code must be a PNG or JPG.',
            'methods.*.qr.max' => 'The QR code must be 3MB or smaller.',
        ];
    }
}
