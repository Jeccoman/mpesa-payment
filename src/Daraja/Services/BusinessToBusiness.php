<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja\Services;

use Siberfx\MpesaPayment\Daraja\DarajaClient;
use Siberfx\MpesaPayment\Enums\CommandId;
use Siberfx\MpesaPayment\Enums\IdentifierType;
use Siberfx\MpesaPayment\Exceptions\ValidationException;
use Siberfx\MpesaPayment\Http\ApiResponse;
use Siberfx\MpesaPayment\Support\Amount;
use Siberfx\MpesaPayment\Support\Id;
use Siberfx\MpesaPayment\Support\Text;

/**
 * Business to Business (B2B) payments and B2B Express Checkout (USSD push to a till).
 */
final readonly class BusinessToBusiness
{
    private const array COMMANDS = [
        CommandId::BusinessPayBill,
        CommandId::BusinessBuyGoods,
        CommandId::DisburseFundsToBusiness,
        CommandId::BusinessToBusinessTransfer,
        CommandId::MerchantToMerchantTransfer,
    ];

    public function __construct(private DarajaClient $client)
    {
    }

    /**
     * Pay another business (paybill or till) from your shortcode.
     */
    public function pay(
        int|float|string $amount,
        string $receiver,
        string $accountReference,
        CommandId $command = CommandId::BusinessPayBill,
        string $remarks = 'Payment',
        string|int|null $requester = null,
        ?IdentifierType $receiverType = null,
        ?string $resultUrl = null,
        ?string $timeoutUrl = null,
        ?string $shortcode = null,
    ): ApiResponse {
        if (! in_array($command, self::COMMANDS, true)) {
            throw new ValidationException(sprintf('[%s] is not a valid B2B command.', $command->value));
        }

        $receiverType ??= $command === CommandId::BusinessBuyGoods ? IdentifierType::TillNumber : IdentifierType::Shortcode;

        $payload = [
            'Initiator' => $this->client->initiator(),
            'SecurityCredential' => $this->client->securityCredential(),
            'CommandID' => $command->value,
            'SenderIdentifierType' => IdentifierType::Shortcode->value,
            'RecieverIdentifierType' => $receiverType->value,
            'Amount' => Amount::whole($amount),
            'PartyA' => $this->client->shortcode($shortcode),
            'PartyB' => $receiver,
            'AccountReference' => $accountReference,
            'Remarks' => Text::remarks($remarks),
            'QueueTimeOutURL' => $this->client->account->callback(['b2b_timeout', 'timeout'], $timeoutUrl),
            'ResultURL' => $this->client->account->callback(['b2b_result', 'result'], $resultUrl),
        ];

        if ($requester !== null) {
            $payload['Requester'] = $this->client->phone($requester);
        }

        return $this->client->post('mpesa/b2b/v1/paymentrequest', $payload);
    }

    /**
     * B2B Express Checkout: push a USSD prompt to the merchant that owns $primaryShortcode,
     * asking them to pay into your shortcode (vendor-initiated till payment).
     */
    public function expressCheckout(
        string $primaryShortcode,
        int|float|string $amount,
        string $paymentReference,
        string $partnerName,
        ?string $receiverShortcode = null,
        ?string $callbackUrl = null,
        ?string $requestReferenceId = null,
    ): ApiResponse {
        return $this->client->post('v1/ussdpush/get-msisdn', [
            'primaryShortCode' => $primaryShortcode,
            'receiverShortCode' => $this->client->shortcode($receiverShortcode),
            'amount' => (string) Amount::whole($amount),
            'paymentRef' => $paymentReference,
            'callbackUrl' => $this->client->account->callback('b2b_checkout', $callbackUrl),
            'partnerName' => $partnerName,
            'RequestRefID' => $requestReferenceId ?? Id::uuid(),
        ]);
    }
}
