<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Config;

use Siberfx\MpesaPayment\Enums\Environment;
use Siberfx\MpesaPayment\Exceptions\ConfigurationException;

/**
 * Credentials and defaults for a Safaricom Daraja (Kenya) account.
 */
final readonly class DarajaAccount
{
    public const string SANDBOX_URL = 'https://sandbox.safaricom.co.ke';
    public const string PRODUCTION_URL = 'https://api.safaricom.co.ke';

    /**
     * @param array<string, string|null> $callbacks
     */
    public function __construct(
        public string $name,
        public Environment $environment,
        public string $consumerKey,
        public string $consumerSecret,
        public ?string $shortcode = null,
        public ?string $passkey = null,
        public ?string $tillNumber = null,
        public ?string $initiatorName = null,
        public ?string $initiatorPassword = null,
        public ?string $securityCredential = null,
        public ?string $certificatePath = null,
        public array $callbacks = [],
        public ?string $baseUrl = null,
        public string $countryCode = '254',
    ) {
        if ($consumerKey === '' || $consumerSecret === '') {
            throw new ConfigurationException(sprintf(
                'M-Pesa account [%s] requires a consumer_key and consumer_secret.',
                $name,
            ));
        }
    }

    /**
     * @param array<string, mixed> $config
     */
    public static function fromArray(string $name, array $config): self
    {
        return new self(
            name: $name,
            environment: Environment::fromMixed($config['environment'] ?? null),
            consumerKey: (string) ($config['consumer_key'] ?? ''),
            consumerSecret: (string) ($config['consumer_secret'] ?? ''),
            shortcode: self::nullable($config['shortcode'] ?? null),
            passkey: self::nullable($config['passkey'] ?? null),
            tillNumber: self::nullable($config['till_number'] ?? null),
            initiatorName: self::nullable($config['initiator_name'] ?? null),
            initiatorPassword: self::nullable($config['initiator_password'] ?? null),
            securityCredential: self::nullable($config['security_credential'] ?? null),
            certificatePath: self::nullable($config['certificate_path'] ?? null),
            callbacks: array_map(self::nullable(...), (array) ($config['callbacks'] ?? [])),
            baseUrl: self::nullable($config['base_url'] ?? null),
            countryCode: (string) ($config['country_code'] ?? '254'),
        );
    }

    public function baseUrl(): string
    {
        return rtrim($this->baseUrl ?? match ($this->environment) {
            Environment::Sandbox => self::SANDBOX_URL,
            Environment::Production => self::PRODUCTION_URL,
        }, '/');
    }

    /**
     * Resolve a callback URL: an explicit override wins, then the first configured key.
     *
     * @param string|list<string> $keys e.g. ['b2c_result', 'result']
     */
    public function callback(string|array $keys, ?string $override = null): string
    {
        if ($override !== null && $override !== '') {
            return $override;
        }

        foreach ((array) $keys as $key) {
            if (($this->callbacks[$key] ?? null) !== null) {
                return (string) $this->callbacks[$key];
            }
        }

        throw new ConfigurationException(sprintf(
            'No [%s] callback URL was provided and none is configured for M-Pesa account [%s].',
            implode('|', (array) $keys),
            $this->name,
        ));
    }

    public function require(string $property, string $configKey): string
    {
        $value = $this->{$property};

        if ($value === null || $value === '') {
            throw ConfigurationException::missing($configKey, $this->name);
        }

        return (string) $value;
    }

    private static function nullable(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
