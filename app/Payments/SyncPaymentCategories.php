<?php

namespace App\Payments;

use App\Models\PaymentCategory;
use App\Models\School;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Writes the school's payment categories, the whole list at once, in the
 * order the screen shows them.
 *
 * Cash is not part of what the screen sends: it is built in, always first,
 * and never renamed or removed.
 *
 * A category the screen no longer carries is deleted if nothing used it,
 * and hidden if a payment or a payment method did, so they still read as
 * they did. A name typed again reuses the category that had it, removed or
 * not, rather than making a second one by the same name.
 */
class SyncPaymentCategories
{
    /**
     * @param  list<array{id: int|null, name: string}>  $categories  every category but Cash
     */
    public function sync(School $school, array $categories): void
    {
        DB::transaction(function () use ($school, $categories) {
            $own = $school->paymentCategories()->where('is_cash', false)->lockForUpdate()->get();
            $claimed = collect($categories)->pluck('id')->filter()->all();
            $kept = [];

            foreach ($categories as $index => $input) {
                $name = trim($input['name']);
                $category = $this->match($own, $input['id'], $name, $claimed, $kept)
                    ?? new PaymentCategory(['school_id' => $school->id, 'is_cash' => false]);

                $category->fill(['name' => $name, 'position' => $index + 1, 'hidden_at' => null])->save();
                $kept[] = $category->id;
            }

            $own->whereNotIn('id', $kept)
                ->whereNull('hidden_at')
                ->each(fn (PaymentCategory $category) => $category->isUsed()
                    ? $category->update(['hidden_at' => now()])
                    : $category->delete());
        });
    }

    /**
     * Which saved category a row is. One the school removed by the same name
     * comes back first. Then the row's own, looked up among this school's,
     * so another school's id finds nothing. Then one still on the list by
     * the same name whose own row is gone, which is a row deleted and typed
     * in again.
     *
     * @param  Collection<int, PaymentCategory>  $own
     * @param  list<int>  $claimed  the ids the screen sent
     * @param  list<int>  $kept  the ones already matched this save
     */
    private function match(Collection $own, ?int $id, string $name, array $claimed, array $kept): ?PaymentCategory
    {
        $free = $own->whereNotIn('id', $kept);

        return $free->first(fn (PaymentCategory $saved) => $saved->hidden_at !== null && self::same($saved->name, $name))
            ?? $free->whereNull('hidden_at')->firstWhere('id', $id)
            ?? $free->first(fn (PaymentCategory $saved) => $saved->hidden_at === null
                && ! in_array($saved->id, $claimed, true)
                && self::same($saved->name, $name));
    }

    /** Names are told apart the way a person reads them: case and spacing aside. */
    public static function same(string $one, string $other): bool
    {
        return mb_strtolower(trim($one)) === mb_strtolower(trim($other));
    }
}
