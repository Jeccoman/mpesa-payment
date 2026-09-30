<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja\Services;

use Siberfx\MpesaPayment\Daraja\DarajaClient;
use Siberfx\MpesaPayment\Enums\CommandId;
use Siberfx\MpesaPayment\Enums\IdentifierType;
use Siberfx\MpesaPayment\Exceptions\ValidationException;
use Siberfx\MpesaPayment\Http\ApiResponse;
use Siberfx\MpesaPayment\Support\Amount;
use Siberfx\MpesaPayment\Support\Text;

/**
 * Account operations: balance, transaction status and reversals.
 *
 * All three are asynchronous — the result is POSTed to your result URL.
 */
final readonly class Account
{
    public function __construct(private DarajaClient $client)
    {
    }

    public function balance(
        string $remarks = 'Balance enquiry',
        IdentifierType $identifierType = IdentifierType::Shortcode,
        ?string $resultUrl = null,
        ?string $timeoutUrl = null,
        ?string $shortcode = null,
    ): ApiResponse {
        return $this->client->post('mpesa/accountbalance/v1/query', [
            'Initiator' => $this->client->initiator(),
            'SecurityCredential' => $this->client->securityCredential(),
            'CommandID' => CommandId::AccountBalance->value,
            'PartyA' => $this->client->shortcode($shortcode),
            'IdentifierType' => $identifierType->value,
            'Remarks' => Text::remarks($remarks, 'Balance enquiry'),
            'QueueTimeOutURL' => $this->client->account->callback(['balance_timeout', 'timeout'], $timeoutUrl),
            'ResultURL' => $this->client->account->callback(['balance_result', 'result'], $resultUrl),
        ], idempotent: true);
    }

    /**
     * Look up a transaction by its M-Pesa receipt ($transactionId) or by the
     * OriginatorConversationID returned when it was initiated.
     */
    public function transactionStatus(
        ?string $transactionId = null,
        ?string $originatorConversationId = null,
        string $remarks = 'Status check',
        string $occasion = '',
        IdentifierType $identifierType = IdentifierType::Shortcode,
        ?string $partyA = null,
        ?string $resultUrl = null,
        ?string $timeoutUrl = null,
    ): ApiResponse {
        if ($transactionId === null && $originatorConversationId === null) {
            throw new ValidationException('Provide a transaction ID or an originator conversation ID.');
        }

        $payload = [
            'Initiator' => $this->client->initiator(),
            'SecurityCredential' => $this->client->securityCredential(),
            'CommandID' => CommandId::TransactionStatusQuery->value,
            'TransactionID' => $transactionId ?? '',
            'PartyA' => $partyA ?? $this->client->shortcode(),
            'IdentifierType' => $identifierType->value,
            'ResultURL' => $this->client->account->callback(['status_result', 'result'], $resultUrl),
            'QueueTimeOutURL' => $this->client->account->callback(['status_timeout', 'timeout'], $timeoutUrl),
            'Remarks' => Text::remarks($remarks, 'Status check'),
            'Occasion' => $occasion,
        ];

        if ($originatorConversationId !== null) {
            $payload['OriginalConversationID'] = $originatorConversationId;
        }

        return $this->client->post('mpesa/transactionstatus/v1/query', $payload, idempotent: true);
    }

    /**
     * Reverse a completed C2B transaction back to the customer.
     */
    public function reverse(
        string $transactionId,
        int|float|string $amount,
        string $remarks = 'Reversal',
        string $occasion = '',
        ?string $receiverParty = null,
        ?string $resultUrl = null,
        ?string $timeoutUrl = null,
    ): ApiResponse {
        return $this->client->post('mpesa/reversal/v1/request', [
            'Initiator' => $this->client->initiator(),
            'SecurityCredential' => $this->client->securityCredential(),
            'CommandID' => CommandId::TransactionReversal->value,
            'TransactionID' => $transactionId,
            'Amount' => Amount::whole($amount),
            'ReceiverParty' => $receiverParty ?? $this->client->shortcode(),
            'RecieverIdentifierType' => IdentifierType::Reversal->value,
            'ResultURL' => $this->client->account->callback(['reversal_result', 'result'], $resultUrl),
            'QueueTimeOutURL' => $this->client->account->callback(['reversal_timeout', 'timeout'], $timeoutUrl),
            'Remarks' => Text::remarks($remarks, 'Reversal'),
            'Occasion' => $occasion,
        ]);
    }
}
