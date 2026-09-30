<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja;

use Siberfx\MpesaPayment\Config\DarajaAccount;
use Siberfx\MpesaPayment\Daraja\Services\Account;
use Siberfx\MpesaPayment\Daraja\Services\BusinessToBusiness;
use Siberfx\MpesaPayment\Daraja\Services\BusinessToCustomer;
use Siberfx\MpesaPayment\Daraja\Services\CustomerToBusiness;
use Siberfx\MpesaPayment\Daraja\Services\DynamicQr;
use Siberfx\MpesaPayment\Daraja\Services\StandingOrder;
use Siberfx\MpesaPayment\Daraja\Services\StkPush;
use Siberfx\MpesaPayment\Daraja\Services\TaxRemittance;

/**
 * Entry point for a Safaricom Daraja (Kenya) account.
 */
final readonly class Daraja
{
    public function __construct(public DarajaClient $client)
    {
    }

    public function config(): DarajaAccount
    {
        return $this->client->account;
    }

    /** M-Pesa Express / STK push. */
    public function stk(): StkPush
    {
        return new StkPush($this->client);
    }

    /** Customer to Business: URL registration and simulation. */
    public function c2b(): CustomerToBusiness
    {
        return new CustomerToBusiness($this->client);
    }

    /** Business to Customer payouts. */
    public function b2c(): BusinessToCustomer
    {
        return new BusinessToCustomer($this->client);
    }

    /** Business to Business payments and B2B Express Checkout. */
    public function b2b(): BusinessToBusiness
    {
        return new BusinessToBusiness($this->client);
    }

    /** Balance, transaction status and reversals. */
    public function account(): Account
    {
        return new Account($this->client);
    }

    /** Dynamic QR codes. */
    public function qr(): DynamicQr
    {
        return new DynamicQr($this->client);
    }

    /** KRA tax remittance. */
    public function tax(): TaxRemittance
    {
        return new TaxRemittance($this->client);
    }

    /** M-Pesa Ratiba standing orders. */
    public function ratiba(): StandingOrder
    {
        return new StandingOrder($this->client);
    }
}
