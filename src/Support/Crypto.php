<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Support;

use Siberfx\MpesaPayment\Exceptions\ConfigurationException;

/**
 * RSA helpers used for Daraja security credentials and OpenAPI session keys.
 */
final class Crypto
{
    /**
     * Encrypt a value with an RSA public key and return it base64 encoded.
     *
     * @param string $key A PEM certificate/public key, a path to one, or a bare base64 DER public key.
     */
    public static function encrypt(string $value, string $key): string
    {
        $publicKey = openssl_pkey_get_public(self::toPem($key));

        if ($publicKey === false) {
            throw new ConfigurationException('Unable to read the M-Pesa public key or certificate: '.(openssl_error_string() ?: 'unknown error'));
        }

        if (! openssl_public_encrypt($value, $encrypted, $publicKey, OPENSSL_PKCS1_PADDING)) {
            throw new ConfigurationException('Unable to encrypt value with the M-Pesa public key: '.(openssl_error_string() ?: 'unknown error'));
        }

        return base64_encode($encrypted);
    }

    /**
     * Generate a Daraja SecurityCredential from the initiator password and the Safaricom certificate.
     */
    public static function securityCredential(string $initiatorPassword, string $certificate): string
    {
        return self::encrypt($initiatorPassword, $certificate);
    }

    private static function toPem(string $key): string
    {
        $key = trim($key);

        if (str_contains($key, '-----BEGIN')) {
            return $key;
        }

        if (strlen($key) < 1024 && ! str_contains($key, "\n") && is_file($key)) {
            $contents = file_get_contents($key);

            if ($contents === false) {
                throw new ConfigurationException(sprintf('Unable to read M-Pesa certificate at [%s].', $key));
            }

            return self::toPem($contents);
        }

        // Bare base64 DER (as issued by the Vodacom OpenAPI portal).
        return "-----BEGIN PUBLIC KEY-----\n"
            .chunk_split(preg_replace('/\s+/', '', $key) ?? '', 64, "\n")
            .'-----END PUBLIC KEY-----';
    }
}
