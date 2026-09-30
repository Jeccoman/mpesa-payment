<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use Siberfx\MpesaPayment\Mpesa as MpesaManager;

/**
 * @method static \Siberfx\MpesaPayment\Daraja\Daraja|\Siberfx\MpesaPayment\OpenApi\OpenApi account(?string $name = null)
 * @method static \Siberfx\MpesaPayment\Daraja\Daraja daraja(?string $name = null)
 * @method static \Siberfx\MpesaPayment\OpenApi\OpenApi openApi(?string $name = null)
 * @method static MpesaManager use(string $name)
 * @method static string defaultAccount()
 * @method static list<string> accounts()
 * @method static \Siberfx\MpesaPayment\Daraja\Services\StkPush stk()
 * @method static \Siberfx\MpesaPayment\Daraja\Services\CustomerToBusiness c2b()
 * @method static \Siberfx\MpesaPayment\Daraja\Services\BusinessToCustomer b2c()
 * @method static \Siberfx\MpesaPayment\Daraja\Services\BusinessToBusiness b2b()
 * @method static \Siberfx\MpesaPayment\Daraja\Services\Account balance()
 * @method static \Siberfx\MpesaPayment\Daraja\Services\DynamicQr qr()
 * @method static \Siberfx\MpesaPayment\Daraja\Services\TaxRemittance tax()
 * @method static \Siberfx\MpesaPayment\Daraja\Services\StandingOrder ratiba()
 *
 * @see MpesaManager
 */
final class Mpesa extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return MpesaManager::class;
    }
}
