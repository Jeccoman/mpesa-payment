<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel\Console;

use Illuminate\Console\Command;
use Siberfx\MpesaPayment\Exceptions\MpesaException;
use Siberfx\MpesaPayment\Mpesa;

final class RegisterUrlsCommand extends Command
{
    protected $signature = 'mpesa:register-urls
        {--account= : The Daraja account to register (defaults to the default account)}
        {--response-type=Completed : What M-Pesa does when validation is unreachable (Completed|Cancelled)}
        {--confirmation= : Override the confirmation URL}
        {--validation= : Override the validation URL}';

    protected $description = 'Register the C2B confirmation and validation URLs with Safaricom';

    public function handle(Mpesa $mpesa): int
    {
        $account = $this->option('account');

        try {
            $response = $mpesa->daraja(is_string($account) ? $account : null)->c2b()->registerUrls(
                confirmationUrl: $this->option('confirmation') ?: null,
                validationUrl: $this->option('validation') ?: null,
                responseType: (string) $this->option('response-type'),
            );
        } catch (MpesaException $e) {
            $this->components->error($e->getMessage());

            return self::FAILURE;
        }

        if ($response->failed()) {
            $this->components->error($response->description() ?? 'Registration failed.');

            return self::FAILURE;
        }

        $this->components->info($response->description() ?? 'C2B URLs registered.');

        return self::SUCCESS;
    }
}
