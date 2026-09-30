<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use Psr\SimpleCache\CacheInterface;
use Siberfx\MpesaPayment\Auth\DarajaTokenProvider;
use Siberfx\MpesaPayment\Auth\OpenApiSessionProvider;
use Siberfx\MpesaPayment\Cache\ArrayCache;
use Siberfx\MpesaPayment\Config\DarajaAccount;
use Siberfx\MpesaPayment\Config\HttpOptions;
use Siberfx\MpesaPayment\Config\OpenApiAccount;
use Siberfx\MpesaPayment\Daraja\Daraja;
use Siberfx\MpesaPayment\Daraja\DarajaClient;
use Siberfx\MpesaPayment\Daraja\Services\Account;
use Siberfx\MpesaPayment\Daraja\Services\BusinessToBusiness;
use Siberfx\MpesaPayment\Daraja\Services\BusinessToCustomer;
use Siberfx\MpesaPayment\Daraja\Services\CustomerToBusiness;
use Siberfx\MpesaPayment\Daraja\Services\DynamicQr;
use Siberfx\MpesaPayment\Daraja\Services\StandingOrder;
use Siberfx\MpesaPayment\Daraja\Services\StkPush;
use Siberfx\MpesaPayment\Daraja\Services\TaxRemittance;
use Siberfx\MpesaPayment\Exceptions\ConfigurationException;
use Siberfx\MpesaPayment\Http\Transport;
use Siberfx\MpesaPayment\OpenApi\OpenApi;

/**
 * M-Pesa gateway manager: resolves named accounts across Daraja and OpenAPI markets.
 *
 * The service shortcuts (stk(), b2c(), ...) operate on the default Daraja account.
 */
final class Mpesa
{
    public const string DRIVER_DARAJA = 'daraja';
    public const string DRIVER_OPENAPI = 'openapi';

    /** @var array<string, array<string, mixed>> */
    private array $accounts;

    private string $default;

    private readonly Transport $transport;

    private readonly CacheInterface $cache;

    /** @var array<string, Daraja|OpenApi> */
    private array $resolved = [];

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config,
        ?CacheInterface $cache = null,
        ?LoggerInterface $logger = null,
        ?ClientInterface $http = null,
    ) {
        $this->accounts = self::normalizeAccounts($config);

        if ($this->accounts === []) {
            throw new ConfigurationException('No M-Pesa accounts are configured.');
        }

        $this->default = (string) ($config['default'] ?? array_key_first($this->accounts));
        $this->cache = $cache ?? new ArrayCache();
        $this->transport = new Transport(
            $http ?? new GuzzleClient(),
            HttpOptions::fromArray((array) ($config['http'] ?? [])),
            $logger ?? new NullLogger(),
        );
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function make(
        array $config,
        ?CacheInterface $cache = null,
        ?LoggerInterface $logger = null,
        ?ClientInterface $http = null,
    ): self {
        return new self($config, $cache, $logger, $http);
    }

    /**
     * Resolve a named account (or the default one).
     */
    public function account(?string $name = null): Daraja|OpenApi
    {
        $name ??= $this->default;

        return $this->resolved[$name] ??= $this->resolve($name);
    }

    /**
     * Resolve a Safaricom Daraja account.
     */
    public function daraja(?string $name = null): Daraja
    {
        $account = $this->account($name);

        if (! $account instanceof Daraja) {
            throw new ConfigurationException(sprintf('M-Pesa account [%s] is not a Daraja account.', $name ?? $this->default));
        }

        return $account;
    }

    /**
     * Resolve a Vodacom M-Pesa OpenAPI account.
     */
    public function openApi(?string $name = null): OpenApi
    {
        $account = $this->account($name);

        if (! $account instanceof OpenApi) {
            throw new ConfigurationException(sprintf('M-Pesa account [%s] is not an OpenAPI account.', $name ?? $this->default));
        }

        return $account;
    }

    /**
     * Change the default account for subsequent calls.
     */
    public function use(string $name): self
    {
        if (! isset($this->accounts[$name])) {
            throw new ConfigurationException(sprintf('M-Pesa account [%s] is not configured.', $name));
        }

        $this->default = $name;

        return $this;
    }

    public function defaultAccount(): string
    {
        return $this->default;
    }

    /**
     * @return list<string>
     */
    public function accounts(): array
    {
        return array_keys($this->accounts);
    }

    public function stk(): StkPush
    {
        return $this->daraja()->stk();
    }

    public function c2b(): CustomerToBusiness
    {
        return $this->daraja()->c2b();
    }

    public function b2c(): BusinessToCustomer
    {
        return $this->daraja()->b2c();
    }

    public function b2b(): BusinessToBusiness
    {
        return $this->daraja()->b2b();
    }

    public function balance(): Account
    {
        return $this->daraja()->account();
    }

    public function qr(): DynamicQr
    {
        return $this->daraja()->qr();
    }

    public function tax(): TaxRemittance
    {
        return $this->daraja()->tax();
    }

    public function ratiba(): StandingOrder
    {
        return $this->daraja()->ratiba();
    }

    private function resolve(string $name): Daraja|OpenApi
    {
        $config = $this->accounts[$name] ?? throw new ConfigurationException(sprintf('M-Pesa account [%s] is not configured.', $name));
        $prefix = (string) ($this->config['cache']['prefix'] ?? 'mpesa');
        $driver = strtolower((string) ($config['driver'] ?? self::DRIVER_DARAJA));

        return match ($driver) {
            self::DRIVER_DARAJA => $this->resolveDaraja(DarajaAccount::fromArray($name, $config), $prefix),
            self::DRIVER_OPENAPI, 'vodacom' => $this->resolveOpenApi(OpenApiAccount::fromArray($name, $config), $prefix, $config),
            default => throw new ConfigurationException(sprintf('Unsupported M-Pesa driver [%s] for account [%s].', $driver, $name)),
        };
    }

    private function resolveDaraja(DarajaAccount $account, string $prefix): Daraja
    {
        return new Daraja(new DarajaClient(
            $account,
            $this->transport,
            new DarajaTokenProvider($account, $this->transport, $this->cache, $prefix),
        ));
    }

    /**
     * @param array<string, mixed> $config
     */
    private function resolveOpenApi(OpenApiAccount $account, string $prefix, array $config): OpenApi
    {
        return new OpenApi(
            $account,
            $this->transport,
            new OpenApiSessionProvider($account, $this->transport, $this->cache, $prefix, (int) ($config['session_ttl'] ?? 3000)),
        );
    }

    /**
     * Accept either a multi-account config or a flat single-account config.
     *
     * @param array<string, mixed> $config
     * @return array<string, array<string, mixed>>
     */
    private static function normalizeAccounts(array $config): array
    {
        if (isset($config['accounts']) && is_array($config['accounts'])) {
            return array_filter($config['accounts'], is_array(...));
        }

        if (isset($config['consumer_key']) || isset($config['api_key'])) {
            return ['default' => $config];
        }

        return [];
    }
}
