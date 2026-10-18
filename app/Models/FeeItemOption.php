<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One priced choice within a fee item, such as Uniform: Small, Medium, Large.
 *
 * The price is in whole centavos, never pesos: 50000 is PHP 500.00. See the
 * fee setup migration for why every amount in SMS v2 is stored this way.
 */
#[Fillable(['school_id', 'fee_item_id', 'name', 'price_centavos', 'position'])]
class FeeItemOption extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['price_centavos' => 'integer'];
    }

    /**
     * @return BelongsTo<FeeItem, $this>
     */
    public function feeItem(): BelongsTo
    {
        return $this->belongsTo(FeeItem::class);
    }
}
