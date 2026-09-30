<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja;

use DateTimeImmutable;
use DateTimeZone;
use GuzzleHttp\RequestOptions;
use Siberfx\MpesaPayment\Auth\DarajaTokenProvider;
use Siberfx\MpesaPayment\Config\DarajaAccount;
use Siberfx\MpesaPayment\Exceptions\ConfigurationException;
use Siberfx\MpesaPayment\Exceptions\RequestException;
use Siberfx\MpesaPayment\Http\ApiResponse;
use Siberfx\MpesaPayment\Http\Transport;
use Siberfx\MpesaPayment\Support\Crypto;
use Siberfx\MpesaPayment\Support\Phone;

/**
 * Authenticated HTTP client for a single Daraja account.
 */
final class DarajaClient
{
    private ?string $securityCredential = null;

    public function __construct(
        public readonly DarajaAccount $account,
        private readonly Transport $transport,
        private readonly DarajaTokenProvider $tokens,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public function post(string $path, array $payload, bool $idempotent = false): ApiResponse
    {
        try {
            return $this->send($path, $payload, $idempotent);
        } catch (RequestException $e) {
            if (! $this->isExpiredToken($e)) {
                throw $e;
            }

            // The request was rejected before processing, so it is safe to resend.
            $this->tokens->forget();

            return $this->send($path, $payload, $idempotent);
        }
    }

    public function token(): string
    {
        return $this->tokens->token();
    }

    /**
     * The encrypted initiator password used by B2C, B2B, reversal, balance and status APIs.
     */
    public function securityCredential(): string
    {
        if ($this->securityCredential !== null) {
            return $this->securityCredential;
        }

        if ($this->account->securityCredential !== null) {
            return $this->securityCredential = $this->account->securityCredential;
        }

        if ($this->account->initiatorPassword === null || $this->account->certificatePath === null) {
            throw new ConfigurationException(sprintf(
                'M-Pesa account [%s] needs either security_credential, or initiator_password with certificate_path.',
                $this->account->name,
            ));
        }

        return $this->securityCredential = Crypto::securityCredential(
            $this->account->initiatorPassword,
            $this->account->certificatePath,
        );
    }

    public function initiator(): string
    {
        return $this->account->require('initiatorName', 'initiator_name');
    }

    public function shortcode(?string $override = null): string
    {
        return $override ?? $this->account->require('shortcode', 'shortcode');
    }

    public function phone(string|int $phone): string
    {
        return Phone::normalize($phone, $this->account->countryCode);
    }

    /**
     * Current timestamp in Nairobi time, formatted as Daraja expects (YmdHis).
     */
    public static function timestamp(): string
    {
        return new DateTimeImmutable('now', new DateTimeZone('Africa/Nairobi'))->format('YmdHis');
    }

    /**
     * The Lipa na M-Pesa Online password: base64(shortcode + passkey + timestamp).
     */
    public function stkPassword(string $shortcode, string $timestamp): string
    {
        return base64_encode($shortcode.$this->account->require('passkey', 'passkey').$timestamp);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function send(string $path, array $payload, bool $idempotent): ApiResponse
    {
        return $this->transport->send('POST', $this->account->baseUrl().'/'.ltrim($path, '/'), [
            RequestOptions::HEADERS => ['Authorization' => 'Bearer '.$this->tokens->token()],
            RequestOptions::JSON => $payload,
        ], $idempotent);
    }

    private function isExpiredToken(RequestException $e): bool
    {
        return $e->statusCode === 401 || str_starts_with((string) $e->errorCode, '404.001.03');
    }
}
