<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel\Events;

use Siberfx\MpesaPayment\Daraja\Callbacks\C2BTransaction;

/**
 * A C2B payment was confirmed (money received).
 */
final readonly class C2BConfirmationReceived
{
    public function __construct(
        public C2BTransaction $transaction,
        public ?string $account = null,
    ) {
    }
}
