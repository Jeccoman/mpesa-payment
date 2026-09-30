<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Laravel;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Siberfx\MpesaPayment\Laravel\Console\RegisterUrlsCommand;
use Siberfx\MpesaPayment\Mpesa;

final class MpesaServiceProvider extends ServiceProvider
{
    private const string CONFIG = __DIR__.'/../../config/mpesa.php';

    public function register(): void
    {
        $this->mergeConfigFrom(self::CONFIG, 'mpesa');

        $this->app->singleton(Mpesa::class, static function (Application $app): Mpesa {
            $repository = $app->make('config');

            /** @var array<string, mixed> $config */
            $config = $repository->get('mpesa', []);

            if (($config['routes']['enabled'] ?? true) && ($config['routes']['auto_callbacks'] ?? true)) {
                $baseUrl = (string) ($config['routes']['base_url'] ?? null ?: $repository->get('app.url', 'http://localhost'));
                $config = CallbackUrls::fill($config, $baseUrl);
            }

            $channel = $config['log_channel'] ?? null;

            return new Mpesa(
                $config,
                $app->make('cache')->store($config['cache']['store'] ?? null),
                $channel ? $app->make('log')->channel($channel) : null,
            );
        });

        $this->app->alias(Mpesa::class, 'mpesa');
    }

    public function boot(): void
    {
        if ($this->app->make('config')->get('mpesa.routes.enabled', true)) {
            $this->loadRoutesFrom(__DIR__.'/../../routes/callbacks.php');
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([self::CONFIG => $this->app->configPath('mpesa.php')], ['mpesa', 'mpesa-config']);

            $this->commands([RegisterUrlsCommand::class]);
        }
    }
}
