<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Exceptions;

use Throwable;

/**
 * Thrown when the M-Pesa API responds with an HTTP error.
 */
final class RequestException extends MpesaException
{
    /**
     * @param array<string, mixed> $body
     */
    public function __construct(
        string $message,
        public readonly int $statusCode,
        public readonly ?string $errorCode = null,
        public readonly ?string $requestId = null,
        public readonly array $body = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function fromResponse(int $statusCode, array $body, string $raw = ''): self
    {
        $message = $body['errorMessage']
            ?? $body['output_ResponseDesc']
            ?? $body['ResponseDescription']
            ?? $body['resultDesc']
            ?? ($raw !== '' ? $raw : 'M-Pesa request failed.');

        $code = $body['errorCode'] ?? $body['output_ResponseCode'] ?? $body['ResponseCode'] ?? null;

        return new self(
            sprintf('M-Pesa API error (HTTP %d): %s', $statusCode, (string) $message),
            $statusCode,
            $code !== null ? (string) $code : null,
            isset($body['requestId']) ? (string) $body['requestId'] : null,
            $body,
        );
    }
}
