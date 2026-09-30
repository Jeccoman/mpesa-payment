<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel\Events;

/**
 * M-Pesa could not process a queued request in time.
 */
final readonly class TimeoutReceived
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public array $payload,
        public ?string $type = null,
        public ?string $account = null,
    ) {
    }
}
