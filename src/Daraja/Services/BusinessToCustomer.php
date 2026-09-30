<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja\Services;

use Siberfx\MpesaPayment\Daraja\DarajaClient;
use Siberfx\MpesaPayment\Enums\CommandId;
use Siberfx\MpesaPayment\Exceptions\ValidationException;
use Siberfx\MpesaPayment\Http\ApiResponse;
use Siberfx\MpesaPayment\Support\Amount;
use Siberfx\MpesaPayment\Support\Id;
use Siberfx\MpesaPayment\Support\Text;

/**
 * Business to Customer (B2C) payouts: salaries, business payments and promotions.
 */
final readonly class BusinessToCustomer
{
    private const array COMMANDS = [
        CommandId::BusinessPayment,
        CommandId::SalaryPayment,
        CommandId::PromotionPayment,
    ];

    public function __construct(private DarajaClient $client)
    {
    }

    /**
     * Send money to a customer's M-Pesa wallet.
     *
     * Pass your own $originatorConversationId to make retries traceable; one is generated otherwise.
     */
    public function pay(
        int|float|string $amount,
        string|int $phone,
        string $remarks = 'Payment',
        CommandId $command = CommandId::BusinessPayment,
        string $occasion = '',
        ?string $resultUrl = null,
        ?string $timeoutUrl = null,
        ?string $originatorConversationId = null,
        ?string $shortcode = null,
    ): ApiResponse {
        if (! in_array($command, self::COMMANDS, true)) {
            throw new ValidationException(sprintf('[%s] is not a valid B2C command.', $command->value));
        }

        return $this->client->post('mpesa/b2c/v3/paymentrequest', [
            'OriginatorConversationID' => $originatorConversationId ?? Id::uuid(),
            'InitiatorName' => $this->client->initiator(),
            'SecurityCredential' => $this->client->securityCredential(),
            'CommandID' => $command->value,
            'Amount' => Amount::whole($amount),
            'PartyA' => $this->client->shortcode($shortcode),
            'PartyB' => $this->client->phone($phone),
            'Remarks' => Text::remarks($remarks),
            'QueueTimeOutURL' => $this->client->account->callback(['b2c_timeout', 'timeout'], $timeoutUrl),
            'ResultURL' => $this->client->account->callback(['b2c_result', 'result'], $resultUrl),
            'Occassion' => $occasion,
        ]);
    }
}
