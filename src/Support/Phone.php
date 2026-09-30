<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Support;

use Siberfx\MpesaPayment\Exceptions\ValidationException;

/**
 * Normalises mobile numbers into the international format M-Pesa expects (e.g. 2547XXXXXXXX).
 */
final class Phone
{
    /**
     * Accepts "0712 345 678", "+254712345678", "254712345678", "712345678" and returns "254712345678".
     */
    public static function normalize(string|int $phone, string $countryCode = '254'): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';
        $countryCode = ltrim($countryCode, '+');

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, $countryCode)) {
            $local = substr($digits, strlen($countryCode));
        } elseif (str_starts_with($digits, '0')) {
            $local = substr($digits, 1);
        } else {
            $local = $digits;
        }

        if (! preg_match('/^[1-9]\d{7,9}$/', $local)) {
            throw new ValidationException(sprintf('The phone number [%s] is not a valid mobile number.', (string) $phone));
        }

        return $countryCode.$local;
    }

    public static function isValid(string|int $phone, string $countryCode = '254'): bool
    {
        try {
            self::normalize($phone, $countryCode);

            return true;
        } catch (ValidationException) {
            return false;
        }
    }

    /**
     * Mask a phone number for logs and receipts, e.g. 254712***678.
     */
    public static function mask(string $phone): string
    {
        $length = strlen($phone);

        if ($length <= 4) {
            return str_repeat('*', $length);
        }

        if ($length <= 9) {
            return substr($phone, 0, 2).str_repeat('*', $length - 4).substr($phone, -2);
        }

        return substr($phone, 0, 6).str_repeat('*', $length - 9).substr($phone, -3);
    }
}
