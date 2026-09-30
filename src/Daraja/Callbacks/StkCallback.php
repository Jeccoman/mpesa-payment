<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja\Callbacks;

use DateTimeImmutable;
use DateTimeZone;
use Siberfx\MpesaPayment\Enums\ResultCode;
use Siberfx\MpesaPayment\Exceptions\ValidationException;

/**
 * The payload M-Pesa POSTs to your STK push callback URL.
 */
final readonly class StkCallback
{
    /**
     * @param array<string, mixed> $metadata
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public string $merchantRequestId,
        public string $checkoutRequestId,
        public int $resultCode,
        public string $resultDescription,
        public array $metadata,
        public array $raw,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        $callback = $payload['Body']['stkCallback'] ?? null;

        if (! is_array($callback) || ! isset($callback['CheckoutRequestID'])) {
            throw new ValidationException('The payload is not a valid STK push callback.');
        }

        $metadata = [];

        foreach ((array) ($callback['CallbackMetadata']['Item'] ?? []) as $item) {
            if (is_array($item) && isset($item['Name'])) {
                $metadata[(string) $item['Name']] = $item['Value'] ?? null;
            }
        }

        return new self(
            merchantRequestId: (string) ($callback['MerchantRequestID'] ?? ''),
            checkoutRequestId: (string) $callback['CheckoutRequestID'],
            resultCode: (int) ($callback['ResultCode'] ?? -1),
            resultDescription: (string) ($callback['ResultDesc'] ?? ''),
            metadata: $metadata,
            raw: $payload,
        );
    }

    public function successful(): bool
    {
        return $this->resultCode === 0;
    }

    public function cancelled(): bool
    {
        return $this->resultCode === ResultCode::CancelledByUser->value;
    }

    public function result(): ?ResultCode
    {
        return ResultCode::tryFrom($this->resultCode);
    }

    public function amount(): ?float
    {
        return isset($this->metadata['Amount']) ? (float) $this->metadata['Amount'] : null;
    }

    public function receiptNumber(): ?string
    {
        return isset($this->metadata['MpesaReceiptNumber']) ? (string) $this->metadata['MpesaReceiptNumber'] : null;
    }

    public function phoneNumber(): ?string
    {
        return isset($this->metadata['PhoneNumber']) ? (string) $this->metadata['PhoneNumber'] : null;
    }

    public function transactionDate(): ?DateTimeImmutable
    {
        $value = $this->metadata['TransactionDate'] ?? null;

        if ($value === null) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('YmdHis', (string) $value, new DateTimeZone('Africa/Nairobi'));

        return $date === false ? null : $date;
    }
}
