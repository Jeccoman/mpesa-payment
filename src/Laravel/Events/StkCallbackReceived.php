<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel\Events;

use Siberfx\MpesaPayment\Daraja\Callbacks\StkCallback;

/**
 * An STK push (M-Pesa Express) result was received.
 */
final readonly class StkCallbackReceived
{
    public function __construct(
        public StkCallback $callback,
        public ?string $account = null,
    ) {
    }
}
