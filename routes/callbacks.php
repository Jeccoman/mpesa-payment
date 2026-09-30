<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Siberfx\MpesaPayment\Laravel\Http\Controllers\CallbackController;
use Siberfx\MpesaPayment\Laravel\Http\Middleware\VerifyMpesaCallback;

Route::group([
    'prefix' => config('mpesa.routes.prefix', 'payments/callbacks'),
    'middleware' => [...(array) config('mpesa.routes.middleware', ['api']), VerifyMpesaCallback::class],
    'as' => 'mpesa.',
], function (): void {
    Route::post('stk', [CallbackController::class, 'stk'])->name('stk');
    Route::post('c2b/validation', [CallbackController::class, 'validation'])->name('c2b.validation');
    Route::post('c2b/confirmation', [CallbackController::class, 'confirmation'])->name('c2b.confirmation');
    Route::post('result/{type?}', [CallbackController::class, 'result'])->name('result');
    Route::post('timeout/{type?}', [CallbackController::class, 'timeout'])->name('timeout');
    Route::post('b2b-checkout', [CallbackController::class, 'b2bCheckout'])->name('b2b-checkout');
    Route::post('ratiba', [CallbackController::class, 'ratiba'])->name('ratiba');
});
