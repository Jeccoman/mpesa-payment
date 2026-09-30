<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja\Callbacks;

use DateTimeImmutable;
use DateTimeZone;
use Siberfx\MpesaPayment\Exceptions\ValidationException;

/**
 * A C2B payment delivered to your validation or confirmation URL.
 */
final readonly class C2BTransaction
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public string $transactionType,
        public string $transactionId,
        public string $transactionTime,
        public float $amount,
        public string $businessShortcode,
        public string $billReference,
        public string $invoiceNumber,
        public ?string $accountBalance,
        public string $thirdPartyTransactionId,
        public string $msisdn,
        public string $firstName,
        public string $middleName,
        public string $lastName,
        public array $raw,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        if (! isset($payload['TransID'], $payload['TransAmount'])) {
            throw new ValidationException('The payload is not a valid C2B transaction.');
        }

        return new self(
            transactionType: (string) ($payload['TransactionType'] ?? ''),
            transactionId: (string) $payload['TransID'],
            transactionTime: (string) ($payload['TransTime'] ?? ''),
            amount: (float) $payload['TransAmount'],
            businessShortcode: (string) ($payload['BusinessShortCode'] ?? ''),
            billReference: (string) ($payload['BillRefNumber'] ?? ''),
            invoiceNumber: (string) ($payload['InvoiceNumber'] ?? ''),
            accountBalance: isset($payload['OrgAccountBalance']) && $payload['OrgAccountBalance'] !== ''
                ? (string) $payload['OrgAccountBalance']
                : null,
            thirdPartyTransactionId: (string) ($payload['ThirdPartyTransID'] ?? ''),
            msisdn: (string) ($payload['MSISDN'] ?? ''),
            firstName: (string) ($payload['FirstName'] ?? ''),
            middleName: (string) ($payload['MiddleName'] ?? ''),
            lastName: (string) ($payload['LastName'] ?? ''),
            raw: $payload,
        );
    }

    public function customerName(): string
    {
        return trim(preg_replace('/\s+/', ' ', "{$this->firstName} {$this->middleName} {$this->lastName}") ?? '');
    }

    public function transactedAt(): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('YmdHis', $this->transactionTime, new DateTimeZone('Africa/Nairobi'));

        return $date === false ? null : $date;
    }

    /**
     * The JSON body to return from a validation URL to accept the payment.
     *
     * @return array{ResultCode: string, ResultDesc: string, ThirdPartyTransID?: string}
     */
    public static function accept(?string $thirdPartyTransactionId = null): array
    {
        $response = ['ResultCode' => '0', 'ResultDesc' => 'Accepted'];

        if ($thirdPartyTransactionId !== null) {
            $response['ThirdPartyTransID'] = $thirdPartyTransactionId;
        }

        return $response;
    }

    /**
     * The JSON body to return from a validation URL to reject the payment.
     *
     * @return array{ResultCode: string, ResultDesc: string}
     */
    public static function reject(C2BRejection $reason = C2BRejection::OtherError): array
    {
        return ['ResultCode' => $reason->value, 'ResultDesc' => 'Rejected'];
    }
}
