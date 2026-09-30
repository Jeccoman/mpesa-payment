<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Enums;

/**
 * Daraja party identifier types.
 */
enum IdentifierType: string
{
    case Msisdn = '1';
    case TillNumber = '2';
    case Shortcode = '4';
    case Reversal = '11';
}
