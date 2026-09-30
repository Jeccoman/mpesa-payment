<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\OpenApi;

use GuzzleHttp\RequestOptions;
use Siberfx\MpesaPayment\Auth\OpenApiSessionProvider;
use Siberfx\MpesaPayment\Config\OpenApiAccount;
use Siberfx\MpesaPayment\Exceptions\ConfigurationException;
use Siberfx\MpesaPayment\Exceptions\RequestException;
use Siberfx\MpesaPayment\Http\ApiResponse;
use Siberfx\MpesaPayment\Http\Transport;
use Siberfx\MpesaPayment\Support\Amount;
use Siberfx\MpesaPayment\Support\Id;
use Siberfx\MpesaPayment\Support\Phone;

/**
 * Vodacom M-Pesa OpenAPI (Tanzania, DRC, Lesotho and other openapi.m-pesa.com markets).
 *
 * Unlike Daraja, these APIs are synchronous: the response carries the final result
 * (output_ResponseCode "INS-0" on success).
 */
final readonly class OpenApi
{
    public function __construct(
        public OpenApiAccount $account,
        private Transport $transport,
        private OpenApiSessionProvider $sessions,
    ) {
    }

    /**
     * Customer to Business, single stage: the customer approves the payment on their phone.
     */
    public function c2b(
        int|float|string $amount,
        string|int $phone,
        string $reference,
        string $description = 'Payment',
        ?string $conversationId = null,
    ): ApiResponse {
        return $this->request('POST', 'c2bPayment/singleStage/', [
            'input_Amount' => Amount::decimal($amount),
            'input_CustomerMSISDN' => $this->phone($phone),
            'input_Country' => $this->account->country,
            'input_Currency' => $this->account->currency,
            'input_ServiceProviderCode' => $this->serviceProvider(),
            'input_TransactionReference' => $reference,
            'input_ThirdPartyConversationID' => $conversationId ?? Id::reference(),
            'input_PurchasedItemsDesc' => $description,
        ]);
    }

    /**
     * Business to Customer payout.
     */
    public function b2c(
        int|float|string $amount,
        string|int $phone,
        string $reference,
        string $description = 'Payment',
        ?string $conversationId = null,
    ): ApiResponse {
        return $this->request('POST', 'b2cPayment/', [
            'input_Amount' => Amount::decimal($amount),
            'input_CustomerMSISDN' => $this->phone($phone),
            'input_Country' => $this->account->country,
            'input_Currency' => $this->account->currency,
            'input_ServiceProviderCode' => $this->serviceProvider(),
            'input_TransactionReference' => $reference,
            'input_ThirdPartyConversationID' => $conversationId ?? Id::reference(),
            'input_PaymentItemsDesc' => $description,
        ]);
    }

    /**
     * Business to Business payment.
     */
    public function b2b(
        int|float|string $amount,
        string $receiverPartyCode,
        string $reference,
        string $description = 'Payment',
        ?string $conversationId = null,
    ): ApiResponse {
        return $this->request('POST', 'b2bPayment/', [
            'input_Amount' => Amount::decimal($amount),
            'input_Country' => $this->account->country,
            'input_Currency' => $this->account->currency,
            'input_PrimaryPartyCode' => $this->serviceProvider(),
            'input_ReceiverPartyCode' => $receiverPartyCode,
            'input_TransactionReference' => $reference,
            'input_ThirdPartyConversationID' => $conversationId ?? Id::reference(),
            'input_PurchasedItemsDesc' => $description,
        ]);
    }

    /**
     * Reverse a previous transaction.
     */
    public function reverse(
        string $transactionId,
        int|float|string $amount,
        ?string $conversationId = null,
    ): ApiResponse {
        return $this->request('PUT', 'reversal/', [
            'input_ReversalAmount' => Amount::decimal($amount),
            'input_Country' => $this->account->country,
            'input_ServiceProviderCode' => $this->serviceProvider(),
            'input_ThirdPartyConversationID' => $conversationId ?? Id::reference(),
            'input_TransactionID' => $transactionId,
        ]);
    }

    /**
     * Query a transaction by transaction ID, conversation ID or third-party conversation ID.
     */
    public function status(string $queryReference, ?string $conversationId = null): ApiResponse
    {
        return $this->request('GET', 'queryTransactionStatus/', [
            'input_QueryReference' => $queryReference,
            'input_ServiceProviderCode' => $this->serviceProvider(),
            'input_ThirdPartyConversationID' => $conversationId ?? Id::reference(),
            'input_Country' => $this->account->country,
        ]);
    }

    /**
     * @param array<string, string> $payload
     */
    private function request(string $method, string $path, array $payload): ApiResponse
    {
        try {
            return $this->send($method, $path, $payload);
        } catch (RequestException $e) {
            if ($e->statusCode !== 401) {
                throw $e;
            }

            // Session expired or not yet active: open a new one and try once more.
            $this->sessions->forget();

            return $this->send($method, $path, $payload);
        }
    }

    /**
     * @param array<string, string> $payload
     */
    private function send(string $method, string $path, array $payload): ApiResponse
    {
        $options = [
            RequestOptions::HEADERS => [
                'Authorization' => 'Bearer '.$this->sessions->bearer(),
                'Origin' => $this->account->origin,
            ],
            $method === 'GET' ? RequestOptions::QUERY : RequestOptions::JSON => $payload,
        ];

        return $this->transport->send($method, $this->account->baseUrl().'/'.$path, $options, idempotent: $method === 'GET');
    }

    private function phone(string|int $phone): string
    {
        return Phone::normalize($phone, $this->account->countryCode);
    }

    private function serviceProvider(): string
    {
        if ($this->account->serviceProviderCode === '') {
            throw ConfigurationException::missing('service_provider_code', $this->account->name);
        }

        return $this->account->serviceProviderCode;
    }
}
