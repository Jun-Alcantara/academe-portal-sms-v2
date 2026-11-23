<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One kind of charge a school makes, such as Tuition, Books, Uniform.
 *
 * Written down once and reused every school year; only its price changes,
 * and that lives on the schedule of fees rather than here.
 *
 * Not arranged by hand. A school's fee items run to hundreds, and an order
 * nobody can hold in their head is not an order, so they read A to Z
 * inside their group, and finding one is what the search box is for.
 *
 * A fee item is never deleted out from under a price list or a student. One
 * nothing relies on goes for good; one something relies on is hidden, which
 * stops it being offered anywhere new and leaves what already uses it alone.
 */
#[Fillable(['school_id', 'fee_category_id', 'name', 'base_price_centavos', 'hidden_at'])]
class FeeItem extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'base_price_centavos' => 'integer',
            'hidden_at' => 'datetime',
        ];
    }

    /**
     * The group it is shown under, or null for one the school has not
     * grouped. Null is ordinary, not missing: grouping is optional.
     *
     * @return BelongsTo<FeeCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(FeeCategory::class, 'fee_category_id');
    }

    /**
     * @return HasMany<FeeItemOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(FeeItemOption::class)->orderBy('position');
    }

    /**
     * The items a school can still choose: everything not hidden.
     *
     * Asked for explicitly rather than applied as a global scope: a hidden
     * item must still resolve when something already points at it, and a
     * scope that hides it everywhere would break the very rows hiding was
     * meant to protect.
     *
     * @param  Builder<self>  $query
     */
    public function scopeInUse(Builder $query): void
    {
        $query->whereNull('hidden_at');
    }
}
