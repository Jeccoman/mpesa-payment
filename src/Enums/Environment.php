<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Enums;

enum Environment: string
{
    case Sandbox = 'sandbox';
    case Production = 'production';

    public static function fromMixed(self|string|null $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return match (strtolower(trim((string) $value))) {
            'production', 'prod', 'live' => self::Production,
            default => self::Sandbox,
        };
    }

    public function isSandbox(): bool
    {
        return $this === self::Sandbox;
    }
}
