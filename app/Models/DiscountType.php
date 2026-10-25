<?php

namespace App\Models;

use App\Enums\DiscountKind;
use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A discount a school offers, such as Sibling discount or Academic scholar:
 * a percentage or a fixed sum off the fee items it names.
 *
 * `amount` means what `kind` says it means. A percentage is in basis points
 * (5000 is 50%), a fixed sum in whole centavos.
 *
 * THE ORDER IS NOT COSMETIC. Unlike grade levels and terms, `position` is
 * the order discounts are applied in when a student holds several, each on
 * the price the one above it left (see ApplyDiscounts). Moving a row
 * changes what a family pays, so do not "tidy" it into alphabetical order.
 */
#[Fillable(['school_id', 'name', 'kind', 'amount', 'position'])]
class DiscountType extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => DiscountKind::class,
            'amount' => 'integer',
        ];
    }

    /**
     * The fee items it comes off. Anything not named here is untouched.
     *
     * @return BelongsToMany<FeeItem, $this>
     */
    public function feeItems(): BelongsToMany
    {
        return $this->belongsToMany(FeeItem::class);
    }
}
