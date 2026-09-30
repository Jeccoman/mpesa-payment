<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Config;

use Siberfx\MpesaPayment\Enums\Environment;
use Siberfx\MpesaPayment\Exceptions\ConfigurationException;

/**
 * Credentials for a Vodacom M-Pesa OpenAPI market (Tanzania, DRC, Lesotho, ...).
 */
final readonly class OpenApiAccount
{
    public const string DEFAULT_HOST = 'https://openapi.m-pesa.com';

    /**
     * Known markets: market path segment => [country, currency, country calling code].
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    public const array MARKETS = [
        'vodacomTZN' => ['TZN', 'TZS', '255'],
        'vodacomDRC' => ['DRC', 'USD', '243'],
        'vodacomLES' => ['LES', 'LSL', '266'],
    ];

    public function __construct(
        public string $name,
        public Environment $environment,
        public string $apiKey,
        public string $publicKey,
        public string $serviceProviderCode,
        public string $market,
        public string $country,
        public string $currency,
        public string $countryCode,
        public string $host = self::DEFAULT_HOST,
        public string $origin = '*',
    ) {
        if ($apiKey === '' || $publicKey === '') {
            throw new ConfigurationException(sprintf(
                'M-Pesa OpenAPI account [%s] requires an api_key and public_key.',
                $name,
            ));
        }
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function fromArray(string $name, array $config): self
    {
        $market = (string) ($config['market'] ?? 'vodacomTZN');
        $defaults = self::MARKETS[$market] ?? [null, null, null];

        $country = $config['country'] ?? $defaults[0];
        $currency = $config['currency'] ?? $defaults[1];
        $countryCode = $config['country_code'] ?? $defaults[2];

        if ($country === null || $currency === null || $countryCode === null) {
            throw new ConfigurationException(sprintf(
                'Unknown M-Pesa OpenAPI market [%s] for account [%s]; set country, currency and country_code explicitly.',
                $market,
                $name,
            ));
        }

        return new self(
            name: $name,
            environment: Environment::fromMixed($config['environment'] ?? null),
            apiKey: trim((string) ($config['api_key'] ?? '')),
            publicKey: trim((string) ($config['public_key'] ?? '')),
            serviceProviderCode: (string) ($config['service_provider_code'] ?? ''),
            market: $market,
            country: (string) $country,
            currency: (string) $currency,
            countryCode: (string) $countryCode,
            host: rtrim((string) ($config['host'] ?? self::DEFAULT_HOST), '/'),
            origin: (string) ($config['origin'] ?? '*'),
        );
    }

    /**
     * Base URL including the environment and market segments.
     */
    public function baseUrl(): string
    {
        $segment = $this->environment->isSandbox() ? 'sandbox' : 'openapi';

        return sprintf('%s/%s/ipg/v2/%s', $this->host, $segment, $this->market);
    }
}
