<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Support;

final class Text
{
    /**
     * Daraja remarks must be 2–100 characters.
     */
    public static function remarks(string $remarks, string $fallback = 'Payment'): string
    {
        $remarks = trim($remarks);

        return mb_strlen($remarks) < 2 ? $fallback : mb_substr($remarks, 0, 100);
    }
}
