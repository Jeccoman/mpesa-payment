<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Exceptions;

final class ConfigurationException extends MpesaException
{
    public static function missing(string $key, string $account): self
    {
        return new self(sprintf('M-Pesa configuration value [%s] is missing for account [%s].', $key, $account));
    }
}
