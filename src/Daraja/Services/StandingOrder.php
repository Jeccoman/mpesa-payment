<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja\Services;

use DateTimeInterface;
use Siberfx\MpesaPayment\Daraja\DarajaClient;
use Siberfx\MpesaPayment\Enums\IdentifierType;
use Siberfx\MpesaPayment\Enums\StandingOrderFrequency;
use Siberfx\MpesaPayment\Enums\TransactionType;
use Siberfx\MpesaPayment\Exceptions\ValidationException;
use Siberfx\MpesaPayment\Http\ApiResponse;
use Siberfx\MpesaPayment\Support\Amount;

/**
 * M-Pesa Ratiba: customer-approved recurring payments (standing orders).
 */
final readonly class StandingOrder
{
    public function __construct(private DarajaClient $client)
    {
    }

    public function create(
        string $name,
        int|float|string $amount,
        string|int $phone,
        DateTimeInterface $startDate,
        DateTimeInterface $endDate,
        StandingOrderFrequency $frequency,
        string $accountReference,
        string $description = 'Subscription',
        TransactionType $type = TransactionType::PayBill,
        ?string $callbackUrl = null,
        ?string $shortcode = null,
    ): ApiResponse {
        if ($endDate < $startDate) {
            throw new ValidationException('The standing order end date must be on or after the start date.');
        }

        $isPayBill = $type === TransactionType::PayBill;

        return $this->client->post('standingorder/v1/createStandingOrderExternal', [
            'StandingOrderName' => $name,
            'StartDate' => $startDate->format('Ymd'),
            'EndDate' => $endDate->format('Ymd'),
            'BusinessShortCode' => $isPayBill
                ? $this->client->shortcode($shortcode)
                : ($shortcode ?? $this->client->account->tillNumber ?? $this->client->shortcode()),
            // The misspelling "Marchant" is what the API expects.
            'TransactionType' => $isPayBill ? 'Standing Order Customer Pay Bill' : 'Standing Order Customer Pay Marchant',
            'ReceiverPartyIdentifierType' => $isPayBill ? IdentifierType::Shortcode->value : IdentifierType::TillNumber->value,
            'Amount' => (string) Amount::whole($amount),
            'PartyA' => $this->client->phone($phone),
            'CallBackURL' => $this->client->account->callback('ratiba', $callbackUrl),
            'AccountReference' => $accountReference,
            'TransactionDesc' => $description,
            'Frequency' => $frequency->value,
        ]);
    }
}
