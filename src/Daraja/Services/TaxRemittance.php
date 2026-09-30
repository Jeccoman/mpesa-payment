<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja\Services;

use Siberfx\MpesaPayment\Daraja\DarajaClient;
use Siberfx\MpesaPayment\Enums\CommandId;
use Siberfx\MpesaPayment\Enums\IdentifierType;
use Siberfx\MpesaPayment\Http\ApiResponse;
use Siberfx\MpesaPayment\Support\Amount;
use Siberfx\MpesaPayment\Support\Text;

/**
 * Remit tax to the Kenya Revenue Authority (KRA) against a Payment Registration Number.
 */
final readonly class TaxRemittance
{
    public const string KRA_SHORTCODE = '572572';

    public function __construct(private DarajaClient $client)
    {
    }

    public function remit(
        int|float|string $amount,
        string $paymentRegistrationNumber,
        string $remarks = 'Tax remittance',
        ?string $resultUrl = null,
        ?string $timeoutUrl = null,
        ?string $shortcode = null,
    ): ApiResponse {
        return $this->client->post('mpesa/b2b/v1/remittax', [
            'Initiator' => $this->client->initiator(),
            'SecurityCredential' => $this->client->securityCredential(),
            'CommandID' => CommandId::PayTaxToKRA->value,
            'SenderIdentifierType' => IdentifierType::Shortcode->value,
            'RecieverIdentifierType' => IdentifierType::Shortcode->value,
            'Amount' => Amount::whole($amount),
            'PartyA' => $this->client->shortcode($shortcode),
            'PartyB' => self::KRA_SHORTCODE,
            'AccountReference' => $paymentRegistrationNumber,
            'Remarks' => Text::remarks($remarks, 'Tax remittance'),
            'QueueTimeOutURL' => $this->client->account->callback(['tax_timeout', 'timeout'], $timeoutUrl),
            'ResultURL' => $this->client->account->callback(['tax_result', 'result'], $resultUrl),
        ]);
    }
}
