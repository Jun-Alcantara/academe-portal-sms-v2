<?php

namespace App\Http\Requests\School\Fees;

use App\Models\FeeItem;
use App\Tenancy\CurrentSchool;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SaveFeeItemsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The fee items the screen has changed, not the whole list.
     *
     * Prices are whole centavos, which is why they are integers here and
     * not decimals. The screen does the one conversion.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'items' => ['present', 'array'],
            'items.*.id' => ['present', 'nullable', 'integer'],
            'items.*.name' => ['required', 'string', 'max:255'],
            // Null is ordinary: grouping a fee item is optional.
            'items.*.fee_category_id' => ['present', 'nullable', 'integer'],
            /*
             * Required for an item with no options, which is checked in
             * after(). One with options may leave it blank: each option
             * carries a price of its own.
             */
            'items.*.base_price_centavos' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'items.*.options' => ['present', 'array'],
            'items.*.options.*.id' => ['present', 'nullable', 'integer'],
            'items.*.options.*.name' => ['required', 'string', 'max:255'],
            /*
             * Capped well below what the column holds. A price typed with
             * the decimal point in the wrong place is far likelier than a
             * school charging more than ten million pesos for a uniform.
             */
            'items.*.options.*.price_centavos' => ['required', 'integer', 'min:0', 'max:1000000000'],
        ];
    }

    /**
     * Two checks the rules above cannot say on their own.
     *
     * An item with no options needs a base price, since nothing else
     * says what it costs.
     *
     * Two fee items at one school cannot share a name.
     *
     * Checked against two things: the other items in this same save, and
     * the ones already stored that this save does not touch. Hidden items
     * are left out of it. One is kept only so what already relies on it
     * still reads, and it must not hold its name against a school that
     * wants to use it again.
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $items = $this->input('items', []);

            if (! is_array($items)) {
                return;
            }

            $untouched = $this->namesNotBeingSaved($items);
            $seen = [];

            foreach ($items as $index => $item) {
                if (is_array($item) && empty($item['options']) && ($item['base_price_centavos'] ?? null) === null) {
                    $validator->errors()->add("items.{$index}.base_price_centavos", 'Give it a base price.');
                }

                $name = mb_strtolower(trim((string) ($item['name'] ?? '')));

                if ($name === '') {
                    continue;
                }

                if (isset($seen[$name])) {
                    $validator->errors()->add(
                        "items.{$index}.name",
                        'You have two fee items with this name. Each one needs a name of its own.',
                    );

                    continue;
                }

                $seen[$name] = true;

                if (in_array($name, $untouched, true)) {
                    $validator->errors()->add(
                        "items.{$index}.name",
                        'Your school already has a fee item with this name.',
                    );
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.*.name.required' => 'Give every fee item a name.',
            'items.*.base_price_centavos.min' => 'A price cannot be less than nothing.',
            'items.*.base_price_centavos.max' => 'That price looks wrong. Check where the decimal point is.',
            'items.*.options.*.name.required' => 'Give every option a name.',
            'items.*.options.*.price_centavos.required' => 'Give every option a price.',
            'items.*.options.*.price_centavos.min' => 'A price cannot be less than nothing.',
            'items.*.options.*.price_centavos.max' => 'That price looks wrong. Check where the decimal point is.',
        ];
    }

    /**
     * The names already in use by items this save leaves alone.
     *
     * @param  array<int, mixed>  $items
     * @return list<string>
     */
    private function namesNotBeingSaved(array $items): array
    {
        $beingSaved = collect($items)->pluck('id')->filter()->all();

        return app(CurrentSchool::class)->getOrFail()
            ->feeItems()
            ->inUse()
            ->when($beingSaved !== [], fn ($query) => $query->whereKeyNot($beingSaved))
            ->get()
            ->map(fn (FeeItem $item) => mb_strtolower(trim($item->name)))
            ->all();
    }
}
