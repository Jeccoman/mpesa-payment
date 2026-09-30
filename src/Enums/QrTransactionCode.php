<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Enums;

/**
 * Dynamic QR transaction codes.
 */
enum QrTransactionCode: string
{
    case BuyGoods = 'BG';
    case WithdrawAgent = 'WA';
    case PayBill = 'PB';
    case SendMoney = 'SM';
    case SendToBusiness = 'SB';
}
