<?php

namespace App\Enums;

/**
 * The optional kind of account a payment-instructions method is.
 */
enum PaymentMethodCategory: string
{
    case Cash = 'cash';
    case Check = 'check';
    case EWallet = 'e_wallet';
    case BankTransfer = 'bank_transfer';

    /**
     * How the category reads on a screen.
     */
    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::Check => 'Check',
            self::EWallet => 'E-Wallet',
            self::BankTransfer => 'Bank Transfer',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $category) => ['value' => $category->value, 'label' => $category->label()],
            self::cases(),
        );
    }
}
