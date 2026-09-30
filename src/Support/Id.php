<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Support;

final class Id
{
    /**
     * Generate an RFC 4122 version 4 UUID.
     */
    public static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /**
     * Generate a short alphanumeric reference, e.g. for OpenAPI conversation IDs.
     */
    public static function reference(int $length = 20): string
    {
        return substr(bin2hex(random_bytes((int) ceil($length / 2))), 0, $length);
    }
}
