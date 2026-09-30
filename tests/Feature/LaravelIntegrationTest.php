<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Tests\Feature;

use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;
use Siberfx\MpesaPayment\Daraja\Callbacks\C2BRejection;
use Siberfx\MpesaPayment\Daraja\Callbacks\C2BTransaction;
use Siberfx\MpesaPayment\Laravel\C2BValidation;
use Siberfx\MpesaPayment\Laravel\Events\C2BConfirmationReceived;
use Siberfx\MpesaPayment\Laravel\Events\ResultReceived;
use Siberfx\MpesaPayment\Laravel\Events\StkCallbackReceived;
use Siberfx\MpesaPayment\Laravel\Facades\Mpesa;
use Siberfx\MpesaPayment\Laravel\MpesaServiceProvider;
use Siberfx\MpesaPayment\Mpesa as MpesaManager;

final class LaravelIntegrationTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [MpesaServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Mpesa' => Mpesa::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.url', 'https://shop.test');
        $app['config']->set('mpesa.accounts.kenya.consumer_key', 'key');
        $app['config']->set('mpesa.accounts.kenya.consumer_secret', 'secret');
        $app['config']->set('mpesa.security.token', 'shared-secret');
    }

    protected function tearDown(): void
    {
        C2BValidation::using(null);

        parent::tearDown();
    }

    public function test_the_manager_is_a_singleton_behind_the_facade(): void
    {
        self::assertInstanceOf(MpesaManager::class, $this->app->make(MpesaManager::class));
        self::assertSame($this->app->make(MpesaManager::class), $this->app->make('mpesa'));
        self::assertSame('kenya', Mpesa::defaultAccount());
    }

    public function test_callback_urls_are_generated_from_the_package_routes(): void
    {
        $callbacks = Mpesa::daraja()->config()->callbacks;

        self::assertSame('https://shop.test/payments/callbacks/stk?account=kenya&token=shared-secret', $callbacks['stk']);
        self::assertSame('https://shop.test/payments/callbacks/c2b/confirmation?account=kenya&token=shared-secret', $callbacks['confirmation']);
        self::assertStringNotContainsStringIgnoringCase('mpesa', $callbacks['validation']);
    }

    public function test_stk_callback_dispatches_an_event(): void
    {
        Event::fake();

        $this->postJson('/payments/callbacks/stk?account=kenya&token=shared-secret', [
            'Body' => ['stkCallback' => [
                'MerchantRequestID' => 'm',
                'CheckoutRequestID' => 'ws_CO_1',
                'ResultCode' => 0,
                'ResultDesc' => 'OK',
                'CallbackMetadata' => ['Item' => [['Name' => 'MpesaReceiptNumber', 'Value' => 'NLJ7RT61SV']]],
            ]],
        ])->assertOk()->assertJson(['ResultCode' => 0]);

        Event::assertDispatched(
            StkCallbackReceived::class,
            fn (StkCallbackReceived $e) => $e->callback->receiptNumber() === 'NLJ7RT61SV' && $e->account === 'kenya',
        );
    }

    public function test_callbacks_without_the_token_are_rejected(): void
    {
        $this->postJson('/payments/callbacks/stk', [])->assertForbidden();
        $this->postJson('/payments/callbacks/stk?token=wrong', [])->assertForbidden();
    }

    public function test_callbacks_from_unknown_ips_are_rejected_when_enabled(): void
    {
        config(['mpesa.security.verify_ip' => true]);

        $this->postJson('/payments/callbacks/timeout?token=shared-secret', [])->assertForbidden();

        $this->withServerVariables(['REMOTE_ADDR' => '196.201.214.200'])
            ->postJson('/payments/callbacks/timeout?token=shared-secret', [])
            ->assertOk();
    }

    public function test_malformed_payloads_are_rejected(): void
    {
        $this->postJson('/payments/callbacks/stk?token=shared-secret', ['nope' => true])->assertUnprocessable();
    }

    public function test_c2b_validation_uses_the_registered_validator(): void
    {
        C2BValidation::using(fn (C2BTransaction $t) => $t->billReference === 'VALID' ?: C2BRejection::InvalidAccountNumber);

        $payload = ['TransID' => 'RKT1', 'TransAmount' => '10', 'BillRefNumber' => 'VALID'];

        $this->postJson('/payments/callbacks/c2b/validation?token=shared-secret', $payload)
            ->assertOk()->assertExactJson(['ResultCode' => '0', 'ResultDesc' => 'Accepted']);

        $this->postJson('/payments/callbacks/c2b/validation?token=shared-secret', ['BillRefNumber' => 'NOPE'] + $payload)
            ->assertOk()->assertJson(['ResultCode' => 'C2B00012']);
    }

    public function test_c2b_confirmation_and_results_dispatch_events(): void
    {
        Event::fake();

        $this->postJson('/payments/callbacks/c2b/confirmation?token=shared-secret', ['TransID' => 'RKT1', 'TransAmount' => '10'])->assertOk();
        $this->postJson('/payments/callbacks/result/b2c?token=shared-secret', ['Result' => ['ResultCode' => 0, 'TransactionID' => 'NLJ']])->assertOk();

        Event::assertDispatched(C2BConfirmationReceived::class, fn ($e) => $e->transaction->transactionId === 'RKT1');
        Event::assertDispatched(ResultReceived::class, fn ($e) => $e->type === 'b2c' && $e->result->transactionId === 'NLJ');
    }

    public function test_register_urls_command_reports_configuration_errors(): void
    {
        config(['mpesa.accounts.kenya.consumer_key' => '']);
        $this->app->forgetInstance(MpesaManager::class);
        Mpesa::clearResolvedInstances();

        $this->artisan('mpesa:register-urls')->assertFailed();
    }
}
