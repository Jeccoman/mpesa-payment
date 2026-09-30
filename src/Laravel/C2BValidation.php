<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel;

use Closure;
use Siberfx\MpesaPayment\Daraja\Callbacks\C2BRejection;
use Siberfx\MpesaPayment\Daraja\Callbacks\C2BTransaction;

/**
 * Decides how the package's C2B validation route answers M-Pesa.
 *
 * Register a validator in a service provider's boot() method:
 *
 *     C2BValidation::using(function (C2BTransaction $payment, ?string $account) {
 *         return Invoice::whereNumber($payment->billReference)->exists()
 *             ?: C2BRejection::InvalidAccountNumber;
 *     });
 *
 * The callback may return true/null (accept), false (reject), a C2BRejection,
 * or a full response array. Without a validator every payment is accepted.
 */
final class C2BValidation
{
    private static ?Closure $validator = null;

    public static function using(?callable $validator): void
    {
        self::$validator = $validator === null ? null : $validator(...);
    }

    /**
     * @return array<string, string>
     */
    public static function respond(C2BTransaction $transaction, ?string $account = null): array
    {
        if (self::$validator === null) {
            return C2BTransaction::accept();
        }

        $outcome = (self::$validator)($transaction, $account);

        return match (true) {
            is_array($outcome) => $outcome,
            $outcome instanceof C2BRejection => C2BTransaction::reject($outcome),
            $outcome === false => C2BTransaction::reject(),
            default => C2BTransaction::accept(),
        };
    }
}
