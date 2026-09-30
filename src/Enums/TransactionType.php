<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Enums;

/**
 * STK push (M-Pesa Express) transaction types.
 */
enum TransactionType: string
{
    case PayBill = 'CustomerPayBillOnline';
    case BuyGoods = 'CustomerBuyGoodsOnline';
}
