<?php

declare(strict_types=1);

namespace App\Payments\Gateways\Daraja;

use App\Payments\Services\Money;
use InvalidArgumentException;

/** Reads the body Daraja posts to the STK callback URL. Pure. The body is unsigned, so it is only ever a hint. */
final class DarajaCallback
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{checkout_request_id: string, merchant_request_id: ?string, result_code: int, result_desc: string, amount_minor: ?int, receipt: ?string, phone: ?string}|null
     */
    public static function parse(array $payload): ?array
    {
        $body = $payload['Body']['stkCallback'] ?? null;
        if (! is_array($body) || ! is_string($body['CheckoutRequestID'] ?? null) || ! is_numeric($body['ResultCode'] ?? null)) {
            return null;
        }
        $items = [];
        foreach ((array) ($body['CallbackMetadata']['Item'] ?? []) as $item) {
            if (is_array($item) && is_string($item['Name'] ?? null)) {
                $items[$item['Name']] = $item['Value'] ?? null;
            }
        }

        return [
            'checkout_request_id' => $body['CheckoutRequestID'],
            'merchant_request_id' => is_string($body['MerchantRequestID'] ?? null) ? $body['MerchantRequestID'] : null,
            'result_code' => (int) $body['ResultCode'],
            'result_desc' => (string) ($body['ResultDesc'] ?? ''),
            'amount_minor' => self::minor($items['Amount'] ?? null),
            'receipt' => is_string($items['MpesaReceiptNumber'] ?? null) ? strtoupper($items['MpesaReceiptNumber']) : null,
            'phone' => isset($items['PhoneNumber']) && is_scalar($items['PhoneNumber']) ? (string) $items['PhoneNumber'] : null,
        ];
    }

    private static function minor(mixed $amount): ?int
    {
        if (! is_numeric($amount)) {
            return null;
        }
        try {
            // JSON gives 1500.0 as a decimal number. Its string form ("1500") is exact for amounts, no arithmetic needed.
            return Money::parse((string) $amount)->minor;
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
