<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel\Http\Controllers;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Siberfx\MpesaPayment\Daraja\Callbacks\C2BTransaction;
use Siberfx\MpesaPayment\Daraja\Callbacks\ResultCallback;
use Siberfx\MpesaPayment\Daraja\Callbacks\StkCallback;
use Siberfx\MpesaPayment\Exceptions\ValidationException;
use Siberfx\MpesaPayment\Laravel\C2BValidation;
use Siberfx\MpesaPayment\Laravel\Events\B2BCheckoutCallbackReceived;
use Siberfx\MpesaPayment\Laravel\Events\C2BConfirmationReceived;
use Siberfx\MpesaPayment\Laravel\Events\C2BValidationReceived;
use Siberfx\MpesaPayment\Laravel\Events\ResultReceived;
use Siberfx\MpesaPayment\Laravel\Events\StandingOrderCallbackReceived;
use Siberfx\MpesaPayment\Laravel\Events\StkCallbackReceived;
use Siberfx\MpesaPayment\Laravel\Events\TimeoutReceived;

/**
 * Receives M-Pesa callbacks and turns them into Laravel events.
 */
final readonly class CallbackController
{
    public function __construct(private Dispatcher $events)
    {
    }

    public function stk(Request $request): JsonResponse
    {
        $callback = $this->parse(fn () => StkCallback::fromArray($request->json()->all()));

        $this->events->dispatch(new StkCallbackReceived($callback, $this->account($request)));

        return $this->acknowledge();
    }

    public function validation(Request $request): JsonResponse
    {
        $transaction = $this->parse(fn () => C2BTransaction::fromArray($request->json()->all()));
        $account = $this->account($request);

        $this->events->dispatch(new C2BValidationReceived($transaction, $account));

        return new JsonResponse(C2BValidation::respond($transaction, $account));
    }

    public function confirmation(Request $request): JsonResponse
    {
        $transaction = $this->parse(fn () => C2BTransaction::fromArray($request->json()->all()));

        $this->events->dispatch(new C2BConfirmationReceived($transaction, $this->account($request)));

        return $this->acknowledge();
    }

    public function result(Request $request, ?string $type = null): JsonResponse
    {
        $result = $this->parse(fn () => ResultCallback::fromArray($request->json()->all()));

        $this->events->dispatch(new ResultReceived($result, $type, $this->account($request)));

        return $this->acknowledge();
    }

    public function timeout(Request $request, ?string $type = null): JsonResponse
    {
        $this->events->dispatch(new TimeoutReceived($request->json()->all(), $type, $this->account($request)));

        return $this->acknowledge();
    }

    public function b2bCheckout(Request $request): JsonResponse
    {
        $this->events->dispatch(new B2BCheckoutCallbackReceived($request->json()->all(), $this->account($request)));

        return $this->acknowledge();
    }

    public function ratiba(Request $request): JsonResponse
    {
        $this->events->dispatch(new StandingOrderCallbackReceived($request->json()->all(), $this->account($request)));

        return $this->acknowledge();
    }

    /**
     * @template T
     *
     * @param callable(): T $parser
     * @return T
     */
    private function parse(callable $parser): mixed
    {
        try {
            return $parser();
        } catch (ValidationException $e) {
            abort(422, $e->getMessage());
        }
    }

    private function account(Request $request): ?string
    {
        $account = $request->query('account');

        return is_string($account) && $account !== '' ? $account : null;
    }

    private function acknowledge(): JsonResponse
    {
        return new JsonResponse(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }
}
