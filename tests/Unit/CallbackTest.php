<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Siberfx\MpesaPayment\Daraja\Callbacks\C2BRejection;
use Siberfx\MpesaPayment\Daraja\Callbacks\C2BTransaction;
use Siberfx\MpesaPayment\Daraja\Callbacks\ResultCallback;
use Siberfx\MpesaPayment\Daraja\Callbacks\StkCallback;
use Siberfx\MpesaPayment\Enums\ResultCode;
use Siberfx\MpesaPayment\Exceptions\ValidationException;

final class CallbackTest extends TestCase
{
    public function test_successful_stk_callback(): void
    {
        $callback = StkCallback::fromArray([
            'Body' => ['stkCallback' => [
                'MerchantRequestID' => '29115-34620561-1',
                'CheckoutRequestID' => 'ws_CO_191220191020363925',
                'ResultCode' => 0,
                'ResultDesc' => 'The service request is processed successfully.',
                'CallbackMetadata' => ['Item' => [
                    ['Name' => 'Amount', 'Value' => 1.00],
                    ['Name' => 'MpesaReceiptNumber', 'Value' => 'NLJ7RT61SV'],
                    ['Name' => 'TransactionDate', 'Value' => 20191219102115],
                    ['Name' => 'PhoneNumber', 'Value' => 254708374149],
                ]],
            ]],
        ]);

        self::assertTrue($callback->successful());
        self::assertSame(1.0, $callback->amount());
        self::assertSame('NLJ7RT61SV', $callback->receiptNumber());
        self::assertSame('254708374149', $callback->phoneNumber());
        self::assertSame('2019-12-19 10:21:15', $callback->transactionDate()?->format('Y-m-d H:i:s'));
    }

    public function test_cancelled_stk_callback(): void
    {
        $callback = StkCallback::fromArray(['Body' => ['stkCallback' => [
            'MerchantRequestID' => 'm',
            'CheckoutRequestID' => 'c',
            'ResultCode' => 1032,
            'ResultDesc' => 'Request cancelled by user',
        ]]]);

        self::assertFalse($callback->successful());
        self::assertTrue($callback->cancelled());
        self::assertSame(ResultCode::CancelledByUser, $callback->result());
        self::assertNull($callback->receiptNumber());
    }

    public function test_invalid_stk_payload(): void
    {
        $this->expectException(ValidationException::class);

        StkCallback::fromArray(['foo' => 'bar']);
    }

    public function test_c2b_transaction(): void
    {
        $transaction = C2BTransaction::fromArray([
            'TransactionType' => 'Pay Bill',
            'TransID' => 'RKTQDM7W6S',
            'TransTime' => '20191122063845',
            'TransAmount' => '10',
            'BusinessShortCode' => '600638',
            'BillRefNumber' => 'invoice008',
            'OrgAccountBalance' => '',
            'MSISDN' => '25470****149',
            'FirstName' => 'John',
            'MiddleName' => '',
            'LastName' => 'Doe',
        ]);

        self::assertSame(10.0, $transaction->amount);
        self::assertSame('invoice008', $transaction->billReference);
        self::assertNull($transaction->accountBalance);
        self::assertSame('John Doe', $transaction->customerName());
        self::assertSame('2019-11-22', $transaction->transactedAt()?->format('Y-m-d'));
        self::assertSame(['ResultCode' => '0', 'ResultDesc' => 'Accepted'], C2BTransaction::accept());
        self::assertSame('C2B00012', C2BTransaction::reject(C2BRejection::InvalidAccountNumber)['ResultCode']);
    }

    public function test_b2c_result_with_parameter_list(): void
    {
        $result = ResultCallback::fromArray(['Result' => [
            'ResultType' => 0,
            'ResultCode' => 0,
            'ResultDesc' => 'The service request is processed successfully.',
            'OriginatorConversationID' => '10571-7910404-1',
            'ConversationID' => 'AG_20191219_00004e48cf7e3533f581',
            'TransactionID' => 'NLJ41HAY6Q',
            'ResultParameters' => ['ResultParameter' => [
                ['Key' => 'TransactionAmount', 'Value' => 10],
                ['Key' => 'TransactionReceipt', 'Value' => 'NLJ41HAY6Q'],
                ['Key' => 'ReceiverPartyPublicName', 'Value' => '254708374149 - John Doe'],
            ]],
            'ReferenceData' => ['ReferenceItem' => ['Key' => 'QueueTimeoutURL', 'Value' => 'https://internalsandbox.safaricom.co.ke/mpesa/b2cresults/v1/submit']],
        ]]);

        self::assertTrue($result->successful());
        self::assertSame(10, $result->parameter('TransactionAmount'));
        self::assertSame('254708374149 - John Doe', $result->parameter('ReceiverPartyPublicName'));
        self::assertArrayHasKey('QueueTimeoutURL', $result->referenceData);
    }

    public function test_balance_result_is_parsed(): void
    {
        $result = ResultCallback::fromArray(['Result' => [
            'ResultCode' => 0,
            'ResultParameters' => ['ResultParameter' => [
                ['Key' => 'AccountBalance', 'Value' => 'Working Account|KES|700000.00|700000.00|0.00|0.00&Utility Account|KES|228037.00|228037.00|0.00|0.00'],
            ]],
        ]]);

        $balances = $result->balances();

        self::assertCount(2, $balances);
        self::assertSame('Utility Account', $balances[1]['account']);
        self::assertSame(228037.0, $balances[1]['available']);
    }
}
