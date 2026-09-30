<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Auth;

use GuzzleHttp\RequestOptions;
use Psr\SimpleCache\CacheInterface;
use Siberfx\MpesaPayment\Config\DarajaAccount;
use Siberfx\MpesaPayment\Exceptions\AuthenticationException;
use Siberfx\MpesaPayment\Exceptions\RequestException;
use Siberfx\MpesaPayment\Http\Transport;

/**
 * Fetches and caches Daraja OAuth access tokens.
 */
final readonly class DarajaTokenProvider
{
    /** Seconds subtracted from the token lifetime to avoid using a token as it expires. */
    private const int EXPIRY_BUFFER = 60;

    public function __construct(
        private DarajaAccount $account,
        private Transport $transport,
        private CacheInterface $cache,
        private string $prefix = 'mpesa',
    ) {
    }

    public function token(): string
    {
        $cached = $this->cache->get($this->key());

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        try {
            $response = $this->transport->send('GET', $this->account->baseUrl().'/oauth/v1/generate', [
                RequestOptions::QUERY => ['grant_type' => 'client_credentials'],
                RequestOptions::AUTH => [$this->account->consumerKey, $this->account->consumerSecret],
            ], idempotent: true);
        } catch (RequestException $e) {
            throw new AuthenticationException(
                sprintf('Unable to authenticate M-Pesa account [%s]: %s', $this->account->name, $e->getMessage()),
                $e->statusCode,
                $e,
            );
        }

        $token = $response->get('access_token');

        if (! is_string($token) || $token === '') {
            throw new AuthenticationException(sprintf(
                'M-Pesa did not return an access token for account [%s].',
                $this->account->name,
            ));
        }

        $ttl = max(1, (int) $response->get('expires_in', 3599) - self::EXPIRY_BUFFER);
        $this->cache->set($this->key(), $token, $ttl);

        return $token;
    }

    public function forget(): void
    {
        $this->cache->delete($this->key());
    }

    private function key(): string
    {
        return sprintf(
            '%s.daraja.token.%s',
            $this->prefix,
            sha1($this->account->environment->value.'|'.$this->account->baseUrl().'|'.$this->account->consumerKey),
        );
    }
}
