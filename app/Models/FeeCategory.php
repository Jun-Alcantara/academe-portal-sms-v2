<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * How a school groups what it charges for — Tuition, Miscellaneous, Other
 * fees, in whatever words it uses.
 *
 * Grouping exists because the list is long: a school's fee items run to
 * tens or hundreds, and nobody can read a flat list of that size.
 *
 * Unlike a fee item, a category is deleted outright when the school removes
 * it. Nothing outside the fee items screen points at one — a price list
 * names fee items, not groups — so its items simply become ungrouped.
 */
#[Fillable(['school_id', 'name', 'position'])]
class FeeCategory extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return HasMany<FeeItem, $this>
     */
    public function feeItems(): HasMany
    {
        return $this->hasMany(FeeItem::class)->orderBy('name');
    }
}
