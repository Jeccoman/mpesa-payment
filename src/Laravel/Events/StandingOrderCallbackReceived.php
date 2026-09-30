<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel\Events;

/**
 * An M-Pesa Ratiba (standing order) notification was received.
 */
final readonly class StandingOrderCallbackReceived
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public array $payload,
        public ?string $account = null,
    ) {
    }
}
