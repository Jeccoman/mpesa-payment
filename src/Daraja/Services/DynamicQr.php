<?php

declare(strict_types=1);

namespace Siberfx\MpesaPayment\Daraja\Services;

use Siberfx\MpesaPayment\Daraja\DarajaClient;
use Siberfx\MpesaPayment\Enums\QrTransactionCode;
use Siberfx\MpesaPayment\Exceptions\ValidationException;
use Siberfx\MpesaPayment\Http\ApiResponse;
use Siberfx\MpesaPayment\Support\Amount;

/**
 * Dynamic M-Pesa QR codes customers can scan with the M-Pesa app.
 */
final readonly class DynamicQr
{
    public function __construct(private DarajaClient $client)
    {
    }

    /**
     * Generate a QR code. The PNG is returned base64 encoded in the "QRCode" field.
     *
     * @param string|null $creditParty Till, paybill, agent number or phone; defaults to the account till/shortcode.
     */
    public function generate(
        int|float|string $amount,
        string $merchantName,
        string $reference,
        QrTransactionCode $code = QrTransactionCode::BuyGoods,
        ?string $creditParty = null,
        int $size = 300,
    ): ApiResponse {
        if ($size < 1) {
            throw new ValidationException('The QR code size must be a positive number of pixels.');
        }

        $creditParty ??= match ($code) {
            QrTransactionCode::BuyGoods => $this->client->account->tillNumber ?? $this->client->shortcode(),
            QrTransactionCode::SendMoney => throw new ValidationException('A phone number credit party is required for Send Money QR codes.'),
            default => $this->client->shortcode(),
        };

        return $this->client->post('mpesa/qrcode/v1/generate', [
            'MerchantName' => $merchantName,
            'RefNo' => $reference,
            'Amount' => Amount::whole($amount),
            'TrxCode' => $code->value,
            'CPI' => $code === QrTransactionCode::SendMoney ? $this->client->phone($creditParty) : $creditParty,
            'Size' => (string) $size,
        ], idempotent: true);
    }

    /**
     * Convenience helper: turn a generate() response into an <img> friendly data URI.
     */
    public static function dataUri(ApiResponse $response): ?string
    {
        $qr = $response->get('QRCode');

        return is_string($qr) && $qr !== '' ? 'data:image/png;base64,'.$qr : null;
    }
}
