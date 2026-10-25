<?php

namespace App\Fees;

/**
 * An amount shared out over a number of payments, to the centavo.
 *
 * Dividing and rounding leaves the payments not adding back up to what was
 * divided, so the odd centavos are handed to the earliest payments, one
 * each, until there are none left. The shares always add up to exactly the
 * amount.
 *
 * The earliest rather than the last because that is what the admission
 * form already shows a family (splitEvenly in priceTable.ts), and the bill
 * must say what the form said. Settled on SV-028.
 */
class SplitEvenly
{
    /**
     * @return list<int> one share per payment, in whole centavos
     */
    public function shares(int $centavos, int $payments): array
    {
        if ($payments <= 0) {
            return [];
        }

        $each = intdiv($centavos, $payments);
        $overflow = $centavos - $each * $payments;

        $shares = [];

        for ($at = 0; $at < $payments; $at++) {
            $shares[] = $each + ($at < $overflow ? 1 : 0);
        }

        return $shares;
    }
}
