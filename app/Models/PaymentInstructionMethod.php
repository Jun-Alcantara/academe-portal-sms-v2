<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Where a family sends money when the school takes payment itself: a bank
 * account or an e-wallet, with an optional QR code.
 *
 * Only exists while the school uses its own payment instructions. Not the
 * cashier's list of how money arrived at the counter, which is separate.
 */
#[Fillable(['school_id', 'name', 'payment_category_id', 'account_number', 'account_name', 'qr_path', 'position'])]
class PaymentInstructionMethod extends Model
{
    use BelongsToSchool, HasFactory;

    /**
     * Which of the school's payment categories it is, if the school said.
     *
     * @return BelongsTo<PaymentCategory, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PaymentCategory::class, 'payment_category_id');
    }

    /** Where the QR code can be seen, or null when there is none. */
    public function qrUrl(): ?string
    {
        return $this->qr_path === null ? null : Storage::disk('public')->url($this->qr_path);
    }
}
