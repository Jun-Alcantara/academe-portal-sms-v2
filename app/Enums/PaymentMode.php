<?php

namespace App\Enums;

/**
 * How a school takes payment from families. It picks exactly one.
 */
enum PaymentMode: string
{
    /** Families pay inside the system, by GCash, Maya or card. */
    case AcademePortal = 'academe_portal';

    /** The school's own accounts, with its own written instructions. */
    case Instructions = 'instructions';
}
