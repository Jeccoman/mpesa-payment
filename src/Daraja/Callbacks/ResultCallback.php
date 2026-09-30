<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja\Callbacks;

use Siberfx\MpesaPayment\Enums\ResultCode;
use Siberfx\MpesaPayment\Exceptions\ValidationException;

/**
 * The asynchronous result for B2C, B2B, tax remittance, balance, status and reversal requests.
 */
final readonly class ResultCallback
{
    /**
     * @param array<string, mixed> $parameters
     * @param array<string, mixed> $referenceData
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public int $resultType,
        public int $resultCode,
        public string $resultDescription,
        public string $originatorConversationId,
        public string $conversationId,
        public string $transactionId,
        public array $parameters,
        public array $referenceData,
        public array $raw,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        $result = $payload['Result'] ?? null;

        if (! is_array($result) || ! array_key_exists('ResultCode', $result)) {
            throw new ValidationException('The payload is not a valid M-Pesa result callback.');
        }

        return new self(
            resultType: (int) ($result['ResultType'] ?? 0),
            resultCode: (int) $result['ResultCode'],
            resultDescription: (string) ($result['ResultDesc'] ?? ''),
            originatorConversationId: (string) ($result['OriginatorConversationID'] ?? ''),
            conversationId: (string) ($result['ConversationID'] ?? ''),
            transactionId: (string) ($result['TransactionID'] ?? ''),
            parameters: self::pairs($result['ResultParameters']['ResultParameter'] ?? []),
            referenceData: self::pairs($result['ReferenceData']['ReferenceItem'] ?? []),
            raw: $payload,
        );
    }

    public function successful(): bool
    {
        return $this->resultCode === 0;
    }

    public function result(): ?ResultCode
    {
        return ResultCode::tryFrom($this->resultCode);
    }

    public function parameter(string $key, mixed $default = null): mixed
    {
        return $this->parameters[$key] ?? $default;
    }

    /**
     * Parse the "AccountBalance" parameter of a balance result into structured rows.
     *
     * @return list<array{account: string, currency: string, available: float, uncleared: float, reserved: float, unreserved: float}>
     */
    public function balances(): array
    {
        $value = $this->parameter('AccountBalance');

        if (! is_string($value) || $value === '') {
            return [];
        }

        $rows = [];

        foreach (explode('&', $value) as $segment) {
            $parts = explode('|', $segment);

            if (count($parts) < 3) {
                continue;
            }

            $rows[] = [
                'account' => $parts[0],
                'currency' => $parts[1],
                'available' => (float) $parts[2],
                'uncleared' => (float) ($parts[3] ?? 0),
                'reserved' => (float) ($parts[4] ?? 0),
                'unreserved' => (float) ($parts[5] ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * Daraja sends either a single {Key, Value} object or a list of them.
     *
     * @return array<string, mixed>
     */
    private static function pairs(mixed $items): array
    {
        if (! is_array($items)) {
            return [];
        }

        if (isset($items['Key'])) {
            $items = [$items];
        }

        $pairs = [];

        foreach ($items as $item) {
            if (is_array($item) && isset($item['Key'])) {
                $pairs[(string) $item['Key']] = $item['Value'] ?? null;
            }
        }

        return $pairs;
    }
}
