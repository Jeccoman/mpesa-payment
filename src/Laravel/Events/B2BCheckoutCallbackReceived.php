<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel\Events;

/**
 * The result of a B2B Express Checkout (USSD push) was received.
 */
final readonly class B2BCheckoutCallbackReceived
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public array $payload,
        public ?string $account = null,
    ) {
    }

    public function successful(): bool
    {
        return (string) ($this->payload['resultCode'] ?? '') === '0';
    }
}
