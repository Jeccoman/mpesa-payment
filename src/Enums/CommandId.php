<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Enums;

/**
 * Daraja CommandID values.
 */
enum CommandId: string
{
    // Customer to business
    case CustomerPayBillOnline = 'CustomerPayBillOnline';
    case CustomerBuyGoodsOnline = 'CustomerBuyGoodsOnline';

    // Business to customer
    case SalaryPayment = 'SalaryPayment';
    case BusinessPayment = 'BusinessPayment';
    case PromotionPayment = 'PromotionPayment';

    // Business to business
    case BusinessPayBill = 'BusinessPayBill';
    case BusinessBuyGoods = 'BusinessBuyGoods';
    case DisburseFundsToBusiness = 'DisburseFundsToBusiness';
    case BusinessToBusinessTransfer = 'BusinessToBusinessTransfer';
    case MerchantToMerchantTransfer = 'MerchantToMerchantTransfer';
    case PayTaxToKRA = 'PayTaxToKRA';

    // Queries
    case TransactionStatusQuery = 'TransactionStatusQuery';
    case AccountBalance = 'AccountBalance';
    case TransactionReversal = 'TransactionReversal';
}
