<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel;

use Siberfx\MpesaPayment\Mpesa;

/**
 * Fills empty Daraja callback URLs with the package's own callback routes.
 */
final class CallbackUrls
{
    /** Callback config key => route path. */
    public const array PATHS = [
        'stk' => 'stk',
        'validation' => 'c2b/validation',
        'confirmation' => 'c2b/confirmation',
        'result' => 'result',
        'timeout' => 'timeout',
        'b2b_checkout' => 'b2b-checkout',
        'ratiba' => 'ratiba',
    ];

    /**
     * @param array<string, mixed> $config The full "mpesa" config array.
     * @return array<string, mixed>
     */
    public static function fill(array $config, string $baseUrl): array
    {
        $base = rtrim($baseUrl, '/').'/'.trim((string) ($config['routes']['prefix'] ?? 'payments/callbacks'), '/');
        $token = (string) ($config['security']['token'] ?? '');

        foreach ((array) ($config['accounts'] ?? []) as $name => $account) {
            if (! is_array($account) || strtolower((string) ($account['driver'] ?? Mpesa::DRIVER_DARAJA)) !== Mpesa::DRIVER_DARAJA) {
                continue;
            }

            $query = http_build_query(array_filter(['account' => (string) $name, 'token' => $token]));

            foreach (self::PATHS as $key => $path) {
                if (($account['callbacks'][$key] ?? null) === null || $account['callbacks'][$key] === '') {
                    $config['accounts'][$name]['callbacks'][$key] = $base.'/'.$path.'?'.$query;
                }
            }
        }

        return $config;
    }
}
