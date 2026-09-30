<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Http;

use ArrayAccess;
use JsonSerializable;
use LogicException;

/**
 * An immutable, array-accessible wrapper around an M-Pesa API response.
 *
 * @implements ArrayAccess<string, mixed>
 */
final readonly class ApiResponse implements ArrayAccess, JsonSerializable
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        public int $status,
        public array $data,
        public string $raw = '',
    ) {
    }

    /**
     * Whether the gateway accepted the request (Daraja ResponseCode "0" or OpenAPI "INS-0").
     *
     * Note: for asynchronous APIs this only means the request was queued; the final
     * result is delivered to your callback URL.
     */
    public function accepted(): bool
    {
        if ($this->status >= 400) {
            return false;
        }

        // Dynamic QR returns a reference in ResponseCode rather than "0".
        if (isset($this->data['QRCode'])) {
            return true;
        }

        $code = $this->data['ResponseHeader']['responseCode']
            ?? $this->data['ResponseCode']
            ?? $this->data['responseCode']
            ?? $this->data['output_ResponseCode']
            ?? $this->data['ResultCode']
            ?? $this->data['code']
            ?? null;

        return $code === null || in_array((string) $code, ['0', '200', 'INS-0'], true);
    }

    public function failed(): bool
    {
        return ! $this->accepted();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->data[$key] ?? $default;
    }

    public function description(): ?string
    {
        $value = $this->data['ResponseDescription']
            ?? $this->data['ResponseHeader']['responseDescription']
            ?? $this->data['responseDesc']
            ?? $this->data['status']
            ?? $this->data['ResultDesc']
            ?? $this->data['output_ResponseDesc']
            ?? $this->data['CustomerMessage']
            ?? null;

        return $value !== null ? (string) $value : null;
    }

    public function merchantRequestId(): ?string
    {
        return $this->string('MerchantRequestID');
    }

    public function checkoutRequestId(): ?string
    {
        return $this->string('CheckoutRequestID');
    }

    public function conversationId(): ?string
    {
        return $this->string('ConversationID') ?? $this->string('output_ConversationID');
    }

    public function originatorConversationId(): ?string
    {
        return $this->string('OriginatorConversationID') ?? $this->string('output_ThirdPartyConversationID');
    }

    public function transactionId(): ?string
    {
        return $this->string('output_TransactionID') ?? $this->string('TransactionID');
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->data;
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->data[$offset]);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->data[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): never
    {
        throw new LogicException('M-Pesa responses are immutable.');
    }

    public function offsetUnset(mixed $offset): never
    {
        throw new LogicException('M-Pesa responses are immutable.');
    }

    private function string(string $key): ?string
    {
        return isset($this->data[$key]) ? (string) $this->data[$key] : null;
    }
}
