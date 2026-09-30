<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Tests\Unit;

use OpenSSLAsymmetricKey;
use PHPUnit\Framework\TestCase;
use Siberfx\MpesaPayment\Exceptions\ConfigurationException;
use Siberfx\MpesaPayment\OpenApi\OpenApi;
use Siberfx\MpesaPayment\Tests\Concerns\FakesHttp;

final class OpenApiTest extends TestCase
{
    use FakesHttp;

    private OpenSSLAsymmetricKey $privateKey;

    private string $publicKey;

    protected function setUp(): void
    {
        $this->privateKey = openssl_pkey_get_private((string) file_get_contents(__DIR__.'/../fixtures/test-private.pem'));
        $pem = (string) file_get_contents(__DIR__.'/../fixtures/test-public.pem');

        // The Vodacom portal issues the key as bare base64 DER, without PEM armour.
        $this->publicKey = preg_replace('/-----[^-]+-----|\s+/', '', $pem);
    }

    public function test_c2b_payment_opens_a_session_and_encrypts_it(): void
    {
        $tz = $this->tanzania([
            self::json(['output_ResponseCode' => 'INS-0', 'output_SessionID' => 'session-1']),
            self::json(['output_ResponseCode' => 'INS-0', 'output_ResponseDesc' => 'Request processed successfully', 'output_TransactionID' => 'TX1', 'output_ConversationID' => 'C1', 'output_ThirdPartyConversationID' => 'T1'], 201),
        ]);

        $response = $tz->c2b(1000, '0754 123 456', 'ORDER-1', 'Shoes', 'conv-1');

        self::assertTrue($response->accepted());
        self::assertSame('TX1', $response->transactionId());

        $session = $this->request(0);
        self::assertSame('https://openapi.m-pesa.com/sandbox/ipg/v2/vodacomTZN/getSession/', (string) $session->getUri());
        self::assertSame('api-key', $this->decrypt($session->getHeaderLine('Authorization')));

        $payment = $this->request(1);
        self::assertSame('https://openapi.m-pesa.com/sandbox/ipg/v2/vodacomTZN/c2bPayment/singleStage/', (string) $payment->getUri());
        self::assertSame('session-1', $this->decrypt($payment->getHeaderLine('Authorization')));
        self::assertSame('*', $payment->getHeaderLine('Origin'));

        self::assertSame([
            'input_Amount' => '1000.00',
            'input_CustomerMSISDN' => '255754123456',
            'input_Country' => 'TZN',
            'input_Currency' => 'TZS',
            'input_ServiceProviderCode' => '000000',
            'input_TransactionReference' => 'ORDER-1',
            'input_ThirdPartyConversationID' => 'conv-1',
            'input_PurchasedItemsDesc' => 'Shoes',
        ], $this->body(1));
    }

    public function test_status_query_uses_get_parameters(): void
    {
        $tz = $this->tanzania([
            self::json(['output_SessionID' => 'session-1']),
            self::json(['output_ResponseCode' => 'INS-0', 'output_ResponseTransactionStatus' => 'Completed']),
        ]);

        $tz->status('TX1');

        $request = $this->request(1);
        self::assertSame('GET', $request->getMethod());
        parse_str($request->getUri()->getQuery(), $query);
        self::assertSame('TX1', $query['input_QueryReference']);
        self::assertSame('TZN', $query['input_Country']);
    }

    public function test_reversal_uses_put(): void
    {
        $tz = $this->tanzania([self::json(['output_SessionID' => 's']), self::json(['output_ResponseCode' => 'INS-0'])]);

        $tz->reverse('TX1', 50);

        self::assertSame('PUT', $this->request(1)->getMethod());
        self::assertSame('50.00', $this->body(1)['input_ReversalAmount']);
    }

    public function test_expired_session_is_renewed(): void
    {
        $tz = $this->tanzania([
            self::json(['output_SessionID' => 'old']),
            self::json(['output_ResponseCode' => 'INS-989', 'output_ResponseDesc' => 'Session expired'], 401),
            self::json(['output_SessionID' => 'new']),
            self::json(['output_ResponseCode' => 'INS-0']),
        ]);

        self::assertTrue($tz->b2c(10, '0754123456', 'PAY-1')->accepted());
        self::assertSame('new', $this->decrypt($this->request(3)->getHeaderLine('Authorization')));
    }

    public function test_production_path_and_other_markets(): void
    {
        $drc = $this->mpesa([
            'default' => 'drc',
            'accounts' => ['drc' => [
                'driver' => 'openapi',
                'environment' => 'production',
                'market' => 'vodacomDRC',
                'api_key' => 'k',
                'public_key' => $this->publicKey,
                'service_provider_code' => '8337',
            ]],
        ])->openApi('drc');

        self::assertSame('https://openapi.m-pesa.com/openapi/ipg/v2/vodacomDRC', $drc->account->baseUrl());
        self::assertSame('USD', $drc->account->currency);
    }

    public function test_unknown_market_requires_explicit_settings(): void
    {
        $this->expectException(ConfigurationException::class);

        $this->mpesa(['accounts' => ['x' => ['driver' => 'openapi', 'market' => 'vodacomXYZ', 'api_key' => 'k', 'public_key' => 'p']]])->openApi('x');
    }

    public function test_driver_mismatch_is_reported(): void
    {
        $this->expectException(ConfigurationException::class);

        $this->mpesa()->openApi('kenya');
    }

    private function tanzania(array $queue): OpenApi
    {
        return $this->mpesa([
            'accounts' => ['tanzania' => [
                'driver' => 'openapi',
                'market' => 'vodacomTZN',
                'api_key' => 'api-key',
                'public_key' => $this->publicKey,
                'service_provider_code' => '000000',
            ]],
        ], $queue)->openApi('tanzania');
    }

    private function decrypt(string $header): string
    {
        openssl_private_decrypt(base64_decode(substr($header, 7)), $plain, $this->privateKey, OPENSSL_PKCS1_PADDING);

        return (string) $plain;
    }
}
