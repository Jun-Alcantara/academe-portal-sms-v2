<?php

namespace App\Payments;

/**
 * Centavos as people read them: ₱1,234.50. For messages and emails; the
 * screens format their own.
 */
class Peso
{
    public static function format(int $centavos): string
    {
        return '₱'.number_format($centavos / 100, 2);
    }
}
