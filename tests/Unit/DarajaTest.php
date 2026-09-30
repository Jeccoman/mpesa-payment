<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Tests\Unit;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\TestCase;
use Siberfx\MpesaPayment\Daraja\Services\DynamicQr;
use Siberfx\MpesaPayment\Enums\CommandId;
use Siberfx\MpesaPayment\Enums\QrTransactionCode;
use Siberfx\MpesaPayment\Enums\StandingOrderFrequency;
use Siberfx\MpesaPayment\Enums\TransactionType;
use Siberfx\MpesaPayment\Exceptions\AuthenticationException;
use Siberfx\MpesaPayment\Exceptions\ConfigurationException;
use Siberfx\MpesaPayment\Exceptions\ConnectionException;
use Siberfx\MpesaPayment\Exceptions\MpesaException;
use Siberfx\MpesaPayment\Exceptions\RequestException;
use Siberfx\MpesaPayment\Exceptions\ValidationException;
use Siberfx\MpesaPayment\Tests\Concerns\FakesHttp;

final class DarajaTest extends TestCase
{
    use FakesHttp;

    public function test_stk_push_sends_a_signed_request(): void
    {
        $mpesa = $this->mpesa(queue: [
            self::token(),
            self::json(['MerchantRequestID' => 'm-1', 'CheckoutRequestID' => 'ws_CO_1', 'ResponseCode' => '0', 'ResponseDescription' => 'Success. Request accepted for processing']),
        ]);

        $response = $mpesa->stk()->push(amount: 10, phone: '0712 345 678', reference: 'INV-001', description: 'Order payment for shoes');

        self::assertTrue($response->accepted());
        self::assertSame('ws_CO_1', $response->checkoutRequestId());

        $auth = $this->request(0);
        self::assertStringEndsWith('/oauth/v1/generate?grant_type=client_credentials', (string) $auth->getUri());
        self::assertSame('Basic '.base64_encode('key:secret'), $auth->getHeaderLine('Authorization'));

        $request = $this->request(1);
        self::assertSame('https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest', (string) $request->getUri());
        self::assertSame('Bearer token-123', $request->getHeaderLine('Authorization'));

        $body = $this->body(1);
        self::assertSame('174379', $body['BusinessShortCode']);
        self::assertSame('254712345678', $body['PartyA']);
        self::assertSame('254712345678', $body['PhoneNumber']);
        self::assertSame('174379', $body['PartyB']);
        self::assertSame(10, $body['Amount']);
        self::assertSame('CustomerPayBillOnline', $body['TransactionType']);
        self::assertSame('https://example.test/stk', $body['CallBackURL']);
        self::assertSame('Order payment', $body['TransactionDesc']);
        self::assertSame(base64_encode('174379passkey'.$body['Timestamp']), $body['Password']);
        self::assertMatchesRegularExpression('/^\d{14}$/', $body['Timestamp']);
    }

    public function test_buy_goods_stk_push_uses_the_till_number(): void
    {
        $mpesa = $this->mpesa(queue: [self::token(), self::json(['ResponseCode' => '0'])]);

        $mpesa->stk()->push(5, '254712345678', 'REF', type: TransactionType::BuyGoods);

        self::assertSame('555555', $this->body(1)['PartyB']);
        self::assertSame('CustomerBuyGoodsOnline', $this->body(1)['TransactionType']);
    }

    public function test_access_token_is_cached_between_requests(): void
    {
        $mpesa = $this->mpesa(queue: [
            self::token(),
            self::json(['ResponseCode' => '0']),
            self::json(['ResponseCode' => '0']),
        ]);

        $mpesa->stk()->push(1, '0712345678', 'A');
        $mpesa->stk()->query('ws_CO_1');

        self::assertCount(3, $this->history);
    }

    public function test_expired_token_is_refreshed_once(): void
    {
        $mpesa = $this->mpesa(queue: [
            self::token(),
            self::json(['errorCode' => '404.001.03', 'errorMessage' => 'Invalid Access Token'], 401),
            self::json(['access_token' => 'token-456', 'expires_in' => '3599']),
            self::json(['ResponseCode' => '0']),
        ]);

        $response = $mpesa->stk()->push(1, '0712345678', 'A');

        self::assertTrue($response->accepted());
        self::assertSame('Bearer token-456', $this->request(3)->getHeaderLine('Authorization'));
    }

    public function test_invalid_credentials_raise_an_authentication_exception(): void
    {
        $mpesa = $this->mpesa(queue: [self::json(['errorMessage' => 'Invalid credentials'], 400)]);

        $this->expectException(AuthenticationException::class);

        $mpesa->stk()->push(1, '0712345678', 'A');
    }

    public function test_api_errors_are_mapped_to_request_exceptions(): void
    {
        $mpesa = $this->mpesa(queue: [
            self::token(),
            self::json(['requestId' => 'r-1', 'errorCode' => '400.002.02', 'errorMessage' => 'Bad Request - Invalid Amount'], 400),
        ]);

        try {
            $mpesa->stk()->push(1, '0712345678', 'A');
            self::fail('Expected a RequestException.');
        } catch (RequestException $e) {
            self::assertSame(400, $e->statusCode);
            self::assertSame('400.002.02', $e->errorCode);
            self::assertSame('r-1', $e->requestId);
            self::assertStringContainsString('Invalid Amount', $e->getMessage());
        }
    }

    public function test_payments_are_not_retried_after_a_server_error(): void
    {
        $mpesa = $this->mpesa(queue: [
            self::token(),
            self::json(['errorMessage' => 'Internal error'], 500),
            self::json(['ResponseCode' => '0']),
        ]);

        try {
            $mpesa->b2c()->pay(100, '0712345678');
            self::fail('Expected a RequestException.');
        } catch (RequestException) {
            self::assertCount(2, $this->history);
        }
    }

    public function test_payments_are_retried_when_the_connection_was_never_established(): void
    {
        $mpesa = $this->mpesa(queue: [
            self::token(),
            new ConnectException('refused', new Request('POST', 'x'), null, ['errno' => 7]),
            self::json(['ResponseCode' => '0']),
        ]);

        self::assertTrue($mpesa->b2c()->pay(100, '0712345678')->accepted());
    }

    public function test_payments_are_not_retried_after_a_timeout(): void
    {
        $mpesa = $this->mpesa(queue: [
            self::token(),
            new ConnectException('timed out', new Request('POST', 'x'), null, ['errno' => 28]),
            self::json(['ResponseCode' => '0']),
        ]);

        $this->expectException(ConnectionException::class);

        $mpesa->b2c()->pay(100, '0712345678');
    }

    public function test_b2c_payment_payload(): void
    {
        $mpesa = $this->mpesa(queue: [self::token(), self::json(['ConversationID' => 'AG_1', 'OriginatorConversationID' => 'abc', 'ResponseCode' => '0'])]);

        $response = $mpesa->b2c()->pay(1500, '+254 712 345 678', 'Salary', CommandId::SalaryPayment, 'March');

        self::assertSame('AG_1', $response->conversationId());
        self::assertStringEndsWith('/mpesa/b2c/v3/paymentrequest', (string) $this->request(1)->getUri());

        $body = $this->body(1);
        self::assertSame('testapi', $body['InitiatorName']);
        self::assertSame('encrypted-credential', $body['SecurityCredential']);
        self::assertSame('SalaryPayment', $body['CommandID']);
        self::assertSame('254712345678', $body['PartyB']);
        self::assertSame('174379', $body['PartyA']);
        self::assertSame('https://example.test/result', $body['ResultURL']);
        self::assertSame('https://example.test/timeout', $body['QueueTimeOutURL']);
        self::assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $body['OriginatorConversationID']);
    }

    public function test_b2c_rejects_non_b2c_commands(): void
    {
        $this->expectException(ValidationException::class);

        $this->mpesa()->b2c()->pay(1, '0712345678', command: CommandId::BusinessPayBill);
    }

    public function test_per_api_callbacks_override_the_shared_ones(): void
    {
        $mpesa = $this->mpesa(
            ['accounts' => ['kenya' => ['callbacks' => ['b2c_result' => 'https://example.test/b2c']]]],
            [self::token(), self::json(['ResponseCode' => '0'])],
        );

        $mpesa->b2c()->pay(1, '0712345678');

        self::assertSame('https://example.test/b2c', $this->body(1)['ResultURL']);
        self::assertSame('https://example.test/timeout', $this->body(1)['QueueTimeOutURL']);
    }

    public function test_b2b_buy_goods_targets_a_till(): void
    {
        $mpesa = $this->mpesa(queue: [self::token(), self::json(['ResponseCode' => '0'])]);

        $mpesa->b2b()->pay(500, '600000', 'ACC-1', CommandId::BusinessBuyGoods, requester: '0712345678');

        $body = $this->body(1);
        self::assertSame('2', $body['RecieverIdentifierType']);
        self::assertSame('4', $body['SenderIdentifierType']);
        self::assertSame('254712345678', $body['Requester']);
    }

    public function test_b2b_express_checkout(): void
    {
        $mpesa = $this->mpesa(
            ['accounts' => ['kenya' => ['callbacks' => ['b2b_checkout' => 'https://example.test/b2b']]]],
            [self::token(), self::json(['code' => '0', 'status' => 'USSD Initiated Successfully'])],
        );

        $response = $mpesa->b2b()->expressCheckout('000001', 100, 'PAY-1', 'Vendor');

        self::assertTrue($response->accepted());
        self::assertStringEndsWith('/v1/ussdpush/get-msisdn', (string) $this->request(1)->getUri());
        self::assertSame('174379', $this->body(1)['receiverShortCode']);
        self::assertSame('100', $this->body(1)['amount']);
    }

    public function test_account_balance_status_and_reversal(): void
    {
        $mpesa = $this->mpesa(queue: [
            self::token(),
            self::json(['ResponseCode' => '0']),
            self::json(['ResponseCode' => '0']),
            self::json(['ResponseCode' => '0']),
        ]);

        $mpesa->balance()->balance();
        $mpesa->balance()->transactionStatus('OEI2AK4Q16');
        $mpesa->balance()->reverse('OEI2AK4Q16', 100);

        self::assertSame('AccountBalance', $this->body(1)['CommandID']);
        self::assertSame('TransactionStatusQuery', $this->body(2)['CommandID']);
        self::assertSame('OEI2AK4Q16', $this->body(2)['TransactionID']);
        self::assertSame('TransactionReversal', $this->body(3)['CommandID']);
        self::assertSame('11', $this->body(3)['RecieverIdentifierType']);
    }

    public function test_transaction_status_needs_an_identifier(): void
    {
        $this->expectException(ValidationException::class);

        $this->mpesa()->balance()->transactionStatus();
    }

    public function test_c2b_register_and_simulate(): void
    {
        $mpesa = $this->mpesa(queue: [self::token(), self::json(['ResponseCode' => '0']), self::json(['ResponseCode' => '0'])]);

        $mpesa->c2b()->registerUrls();
        $mpesa->c2b()->simulate(10, '0712345678', 'ACC');

        self::assertSame('https://example.test/confirm', $this->body(1)['ConfirmationURL']);
        self::assertSame('https://example.test/validate', $this->body(1)['ValidationURL']);
        self::assertSame('ACC', $this->body(2)['BillRefNumber']);
    }

    public function test_c2b_simulation_is_blocked_in_production(): void
    {
        $this->expectException(MpesaException::class);

        $this->mpesa(['accounts' => ['kenya' => ['environment' => 'production']]])->c2b()->simulate(1, '0712345678');
    }

    public function test_production_uses_the_live_host(): void
    {
        $mpesa = $this->mpesa(['accounts' => ['kenya' => ['environment' => 'production']]], [self::token(), self::json(['ResponseCode' => '0'])]);

        $mpesa->stk()->push(1, '0712345678', 'A');

        self::assertStringStartsWith('https://api.safaricom.co.ke/', (string) $this->request(1)->getUri());
    }

    public function test_dynamic_qr_and_data_uri(): void
    {
        $mpesa = $this->mpesa(queue: [self::token(), self::json(['ResponseCode' => 'AG_2024', 'QRCode' => 'iVBORw0KGgo='])]);

        $response = $mpesa->qr()->generate(250, 'Shop', 'INV-9', QrTransactionCode::BuyGoods);

        self::assertTrue($response->accepted());
        self::assertSame('555555', $this->body(1)['CPI']);
        self::assertSame('data:image/png;base64,iVBORw0KGgo=', DynamicQr::dataUri($response));
    }

    public function test_tax_remittance_pays_kra(): void
    {
        $mpesa = $this->mpesa(queue: [self::token(), self::json(['ResponseCode' => '0'])]);

        $mpesa->tax()->remit(1000, 'PRN1234XN');

        self::assertSame('572572', $this->body(1)['PartyB']);
        self::assertSame('PayTaxToKRA', $this->body(1)['CommandID']);
        self::assertSame('PRN1234XN', $this->body(1)['AccountReference']);
    }

    public function test_ratiba_standing_order(): void
    {
        $mpesa = $this->mpesa(
            ['accounts' => ['kenya' => ['callbacks' => ['ratiba' => 'https://example.test/ratiba']]]],
            [self::token(), self::json(['ResponseHeader' => ['responseCode' => '200', 'responseDescription' => 'Request accepted for processing']])],
        );

        $response = $mpesa->ratiba()->create(
            'Gym', 1500, '0712345678',
            new \DateTimeImmutable('2026-10-01'), new \DateTimeImmutable('2027-10-01'),
            StandingOrderFrequency::Monthly, 'MEMBER-1',
        );

        self::assertTrue($response->accepted());
        self::assertSame('Request accepted for processing', $response->description());
        self::assertSame('20261001', $this->body(1)['StartDate']);
        self::assertSame('4', $this->body(1)['Frequency']);
        self::assertSame('Standing Order Customer Pay Bill', $this->body(1)['TransactionType']);
    }

    public function test_missing_initiator_configuration_is_reported(): void
    {
        $mpesa = $this->mpesa(['accounts' => ['kenya' => ['security_credential' => null]]]);

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('security_credential');

        $mpesa->b2c()->pay(1, '0712345678');
    }

    public function test_security_credential_is_generated_from_a_certificate(): void
    {
        // Exercises the file-path form of certificate_path.
        $key = openssl_pkey_get_private((string) file_get_contents(__DIR__.'/../fixtures/test-private.pem'));
        $public = __DIR__.'/../fixtures/test-public.pem';

        $mpesa = $this->mpesa(
            ['accounts' => ['kenya' => ['security_credential' => null, 'initiator_password' => 'Safaricom999!', 'certificate_path' => $public]]],
            [self::token(), self::json(['ResponseCode' => '0'])],
        );

        $mpesa->b2c()->pay(1, '0712345678');

        openssl_private_decrypt(base64_decode($this->body(1)['SecurityCredential']), $plain, $key, OPENSSL_PKCS1_PADDING);
        self::assertSame('Safaricom999!', $plain);
    }

    public function test_stk_reference_length_is_validated(): void
    {
        $this->expectException(ValidationException::class);

        $this->mpesa()->stk()->push(1, '0712345678', 'THIS-IS-TOO-LONG');
    }

    public function test_multiple_accounts(): void
    {
        $mpesa = $this->mpesa(
            ['accounts' => ['second' => ['consumer_key' => 'k2', 'consumer_secret' => 's2', 'shortcode' => '600000', 'passkey' => 'p', 'callbacks' => ['stk' => 'https://example.test/s']]]],
            [self::token(), self::json(['ResponseCode' => '0'])],
        );

        $mpesa->daraja('second')->stk()->push(1, '0712345678', 'A');

        self::assertSame(['kenya', 'second'], $mpesa->accounts());
        self::assertSame('Basic '.base64_encode('k2:s2'), $this->request(0)->getHeaderLine('Authorization'));
        self::assertSame('600000', $this->body(1)['BusinessShortCode']);
    }
}
