<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel\Events;

use Siberfx\MpesaPayment\Daraja\Callbacks\ResultCallback;

/**
 * An asynchronous result (B2C, B2B, balance, status, reversal, tax) was received.
 *
 * $type is the optional route segment, e.g. "b2c" for /mpesa/callbacks/result/b2c.
 */
final readonly class ResultReceived
{
    public function __construct(
        public ResultCallback $result,
        public ?string $type = null,
        public ?string $account = null,
    ) {
    }
}
