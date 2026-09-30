<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Enums;

/**
 * M-Pesa Ratiba (standing order) frequencies.
 */
enum StandingOrderFrequency: string
{
    case OneOff = '1';
    case Daily = '2';
    case Weekly = '3';
    case Monthly = '4';
    case BiMonthly = '5';
    case Quarterly = '6';
    case HalfYearly = '7';
    case Yearly = '8';
}
