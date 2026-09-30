<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Auth;

use GuzzleHttp\RequestOptions;
use Psr\SimpleCache\CacheInterface;
use Siberfx\MpesaPayment\Config\OpenApiAccount;
use Siberfx\MpesaPayment\Exceptions\AuthenticationException;
use Siberfx\MpesaPayment\Exceptions\RequestException;
use Siberfx\MpesaPayment\Http\Transport;
use Siberfx\MpesaPayment\Support\Crypto;

/**
 * Creates and caches Vodacom M-Pesa OpenAPI session keys.
 */
final readonly class OpenApiSessionProvider
{
    public function __construct(
        private OpenApiAccount $account,
        private Transport $transport,
        private CacheInterface $cache,
        private string $prefix = 'mpesa',
        private int $ttl = 3000,
    ) {
    }

    /**
     * The session ID, encrypted with the market public key, ready for a Bearer header.
     */
    public function bearer(): string
    {
        return Crypto::encrypt($this->sessionId(), $this->account->publicKey);
    }

    public function sessionId(): string
    {
        $cached = $this->cache->get($this->key());

        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        try {
            $response = $this->transport->send('GET', $this->account->baseUrl().'/getSession/', [
                RequestOptions::HEADERS => [
                    'Authorization' => 'Bearer '.Crypto::encrypt($this->account->apiKey, $this->account->publicKey),
                    'Origin' => $this->account->origin,
                ],
            ], idempotent: true);
        } catch (RequestException $e) {
            throw new AuthenticationException(
                sprintf('Unable to open an M-Pesa OpenAPI session for account [%s]: %s', $this->account->name, $e->getMessage()),
                $e->statusCode,
                $e,
            );
        }

        $session = $response->get('output_SessionID');

        if (! is_string($session) || $session === '') {
            throw new AuthenticationException(sprintf(
                'M-Pesa OpenAPI did not return a session ID for account [%s].',
                $this->account->name,
            ));
        }

        $this->cache->set($this->key(), $session, $this->ttl);

        return $session;
    }

    public function forget(): void
    {
        $this->cache->delete($this->key());
    }

    private function key(): string
    {
        return sprintf(
            '%s.openapi.session.%s',
            $this->prefix,
            sha1($this->account->environment->value.'|'.$this->account->market.'|'.$this->account->apiKey),
        );
    }
}
