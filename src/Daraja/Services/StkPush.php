<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja\Services;

use Siberfx\MpesaPayment\Daraja\DarajaClient;
use Siberfx\MpesaPayment\Enums\TransactionType;
use Siberfx\MpesaPayment\Exceptions\ValidationException;
use Siberfx\MpesaPayment\Http\ApiResponse;
use Siberfx\MpesaPayment\Support\Amount;

/**
 * M-Pesa Express (Lipa na M-Pesa Online / STK push).
 */
final readonly class StkPush
{
    public function __construct(private DarajaClient $client)
    {
    }

    /**
     * Prompt the customer's phone to authorise a payment.
     *
     * For Buy Goods, the till number is taken from the account's till_number unless $partyB is given.
     */
    public function push(
        int|float|string $amount,
        string|int $phone,
        string $reference,
        string $description = 'Payment',
        TransactionType $type = TransactionType::PayBill,
        ?string $callbackUrl = null,
        ?string $shortcode = null,
        ?string $partyB = null,
    ): ApiResponse {
        if ($reference === '' || mb_strlen($reference) > 12) {
            throw new ValidationException('The STK push account reference must be between 1 and 12 characters.');
        }

        $shortcode = $this->client->shortcode($shortcode);
        $phone = $this->client->phone($phone);
        $timestamp = DarajaClient::timestamp();

        $partyB ??= $type === TransactionType::BuyGoods
            ? ($this->client->account->tillNumber ?? $shortcode)
            : $shortcode;

        return $this->client->post('mpesa/stkpush/v1/processrequest', [
            'BusinessShortCode' => $shortcode,
            'Password' => $this->client->stkPassword($shortcode, $timestamp),
            'Timestamp' => $timestamp,
            'TransactionType' => $type->value,
            'Amount' => Amount::whole($amount),
            'PartyA' => $phone,
            'PartyB' => $partyB,
            'PhoneNumber' => $phone,
            'CallBackURL' => $this->client->account->callback('stk', $callbackUrl),
            'AccountReference' => $reference,
            'TransactionDesc' => mb_substr($description !== '' ? $description : 'Payment', 0, 13),
        ]);
    }

    /**
     * Query the status of a previous STK push.
     */
    public function query(string $checkoutRequestId, ?string $shortcode = null): ApiResponse
    {
        $shortcode = $this->client->shortcode($shortcode);
        $timestamp = DarajaClient::timestamp();

        return $this->client->post('mpesa/stkpushquery/v1/query', [
            'BusinessShortCode' => $shortcode,
            'Password' => $this->client->stkPassword($shortcode, $timestamp),
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $checkoutRequestId,
        ], idempotent: true);
    }
}
