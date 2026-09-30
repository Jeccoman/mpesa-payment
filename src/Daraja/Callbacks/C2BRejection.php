<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja\Callbacks;

/**
 * Result codes a validation URL may return to reject a C2B payment.
 */
enum C2BRejection: string
{
    case InvalidMsisdn = 'C2B00011';
    case InvalidAccountNumber = 'C2B00012';
    case InvalidAmount = 'C2B00013';
    case InvalidKyc = 'C2B00014';
    case InvalidShortcode = 'C2B00015';
    case OtherError = 'C2B00016';
}
