<?php

namespace App\Enums;

/**
 * Which kind of number a discount type's amount is.
 *
 * A percentage is stored in basis points (5000 is 50%), a fixed sum in whole
 * centavos. Kept as its own column so the number never has to be guessed at.
 */
enum DiscountKind: string
{
    case Percentage = 'percentage';
    case Fixed = 'fixed';
}
