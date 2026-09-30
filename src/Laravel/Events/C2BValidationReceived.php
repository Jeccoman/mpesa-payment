<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel\Events;

use Siberfx\MpesaPayment\Daraja\Callbacks\C2BTransaction;

/**
 * A C2B payment is awaiting validation. Use C2BValidation::using() to accept or reject it.
 */
final readonly class C2BValidationReceived
{
    public function __construct(
        public C2BTransaction $transaction,
        public ?string $account = null,
    ) {
    }
}
