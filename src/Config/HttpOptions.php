<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Config;

final readonly class HttpOptions
{
    public function __construct(
        public float $timeout = 30.0,
        public float $connectTimeout = 10.0,
        public int $retries = 2,
        public int $retryDelayMs = 250,
        public bool|string $verify = true,
    ) {
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function fromArray(array $config): self
    {
        return new self(
            timeout: (float) ($config['timeout'] ?? 30),
            connectTimeout: (float) ($config['connect_timeout'] ?? 10),
            retries: max(0, (int) ($config['retries'] ?? 2)),
            retryDelayMs: max(0, (int) ($config['retry_delay_ms'] ?? 250)),
            verify: $config['verify'] ?? true,
        );
    }
}
