<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja\Services;

use Siberfx\MpesaPayment\Daraja\DarajaClient;
use Siberfx\MpesaPayment\Enums\CommandId;
use Siberfx\MpesaPayment\Exceptions\MpesaException;
use Siberfx\MpesaPayment\Exceptions\ValidationException;
use Siberfx\MpesaPayment\Http\ApiResponse;
use Siberfx\MpesaPayment\Support\Amount;

/**
 * Customer to Business (C2B): URL registration and sandbox simulation.
 */
final readonly class CustomerToBusiness
{
    public function __construct(private DarajaClient $client)
    {
    }

    /**
     * Register the validation and confirmation URLs for a shortcode.
     *
     * @param 'Completed'|'Cancelled' $responseType What M-Pesa does if your validation URL is unreachable.
     */
    public function registerUrls(
        ?string $confirmationUrl = null,
        ?string $validationUrl = null,
        string $responseType = 'Completed',
        ?string $shortcode = null,
    ): ApiResponse {
        if (! in_array($responseType, ['Completed', 'Cancelled'], true)) {
            throw new ValidationException('The C2B response type must be "Completed" or "Cancelled".');
        }

        return $this->client->post('mpesa/c2b/v2/registerurl', [
            'ShortCode' => $this->client->shortcode($shortcode),
            'ResponseType' => $responseType,
            'ConfirmationURL' => $this->client->account->callback('confirmation', $confirmationUrl),
            'ValidationURL' => $this->client->account->callback('validation', $validationUrl),
        ], idempotent: true);
    }

    /**
     * Simulate a customer payment. Only available in the sandbox.
     */
    public function simulate(
        int|float|string $amount,
        string|int $phone,
        ?string $billReference = null,
        CommandId $command = CommandId::CustomerPayBillOnline,
        ?string $shortcode = null,
    ): ApiResponse {
        if (! $this->client->account->environment->isSandbox()) {
            throw new MpesaException('C2B simulation is only available in the sandbox environment.');
        }

        $payload = [
            'ShortCode' => $this->client->shortcode($shortcode),
            'CommandID' => $command->value,
            'Amount' => Amount::whole($amount),
            'Msisdn' => $this->client->phone($phone),
        ];

        if ($command === CommandId::CustomerPayBillOnline) {
            $payload['BillRefNumber'] = $billReference ?? '';
        }

        return $this->client->post('mpesa/c2b/v1/simulate', $payload);
    }
}
