<?php

namespace App\Models;

use App\Tenancy\BelongsToSchool;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * How money reached the school: Cash, Bank Transfer, Check, E-Wallet.
 *
 * Each school keeps its own list. Every payment method on Payment Settings
 * belongs to one, and a payment the cashier records through that method is
 * counted under it. Cash is built in: it cannot be renamed or removed, it
 * needs no payment method, and it is the one category that asks for no
 * reference number.
 *
 * A category already used is hidden when the school removes it, never
 * deleted, so whatever used it still reads as it did.
 */
#[Fillable(['school_id', 'name', 'is_cash', 'position', 'hidden_at'])]
class PaymentCategory extends Model
{
    use BelongsToSchool;

    /** What a new school starts with, Cash first. */
    public const STARTING = ['Cash', 'Bank Transfer', 'Check', 'E-Wallet'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_cash' => 'boolean',
            'position' => 'integer',
            'hidden_at' => 'datetime',
        ];
    }

    /** Gives a school the starting list. */
    public static function startFor(School $school): void
    {
        foreach (self::STARTING as $position => $name) {
            self::query()->create([
                'school_id' => $school->id,
                'name' => $name,
                'is_cash' => $name === 'Cash',
                'position' => $position,
            ]);
        }
    }

    /**
     * Still offered: not removed by the school.
     *
     * @param  Builder<self>  $query
     */
    public function scopeOffered(Builder $query): void
    {
        $query->whereNull('hidden_at');
    }

    /** Whether removing it has to hide it rather than delete it. */
    public function isUsed(): bool
    {
        return $this->payments()->exists() || $this->paymentMethods()->exists();
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<PaymentInstructionMethod, $this>
     */
    public function paymentMethods(): HasMany
    {
        return $this->hasMany(PaymentInstructionMethod::class);
    }
}
