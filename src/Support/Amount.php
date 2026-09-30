<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Support;

use Siberfx\MpesaPayment\Exceptions\ValidationException;

final class Amount
{
    /**
     * Daraja only accepts whole, positive amounts.
     */
    public static function whole(int|float|string $amount): int
    {
        if (! is_numeric($amount)) {
            throw new ValidationException(sprintf('The amount [%s] is not numeric.', (string) $amount));
        }

        $value = (float) $amount;

        if ($value < 1) {
            throw new ValidationException('The amount must be at least 1.');
        }

        if (floor($value) !== $value) {
            throw new ValidationException(sprintf('The amount [%s] must be a whole number.', (string) $amount));
        }

        return (int) $value;
    }

    /**
     * OpenAPI markets accept decimal amounts with up to two places.
     */
    public static function decimal(int|float|string $amount): string
    {
        if (! is_numeric($amount) || (float) $amount <= 0) {
            throw new ValidationException(sprintf('The amount [%s] must be a positive number.', (string) $amount));
        }

        return number_format((float) $amount, 2, '.', '');
    }
}
