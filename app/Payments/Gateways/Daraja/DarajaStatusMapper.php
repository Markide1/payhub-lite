<?php

declare(strict_types=1);

namespace App\Payments\Gateways\Daraja;

use App\Payments\Data\GatewayResult;
use App\Payments\Enums\AttemptStatus;

/** Turns an STK Query answer into a GatewayResult. Pure, no HTTP. */
final class DarajaStatusMapper
{
    /**
     * @param  array<string, mixed>  $json  the STK Query response body
     * @param  array<string, mixed>|null  $callback  what the callback told us earlier, if it arrived
     */
    public static function fromQuery(int $http, array $json, ?array $callback, int $requestedMinor, ?string $checkoutId): GatewayResult
    {
        $code = $json['ResultCode'] ?? null;
        $message = strtolower((string) ($json['errorMessage'] ?? $json['ResultDesc'] ?? ''));
        // While the payer is still deciding Daraja answers with an error, not with a result.
        if ($code === null || ! is_numeric($code) || $http === 429 || str_contains($message, 'being processed')) {
            return new GatewayResult(AttemptStatus::PendingPayer, providerReference: $checkoutId, raw: ['daraja_note' => $message !== '' ? mb_substr($message, 0, 120) : 'no_result_yet']);
        }
        $code = (int) $code;
        $raw = ['result_code' => $code, 'result_desc' => mb_substr((string) ($json['ResultDesc'] ?? ''), 0, 160)];

        return match (true) {
            $code === 0 => self::success($callback, $requestedMinor, $checkoutId, $raw),
            $code === 4999 => new GatewayResult(AttemptStatus::PendingPayer, providerReference: $checkoutId, raw: $raw),
            $code === 1032 => new GatewayResult(AttemptStatus::CancelledByPayer, providerReference: $checkoutId, raw: $raw),
            $code === 1037 => new GatewayResult(AttemptStatus::TimedOut, providerReference: $checkoutId, raw: $raw),
            // Zero is the only success code, so any other final code is a failure (wrong PIN, no funds, and so on).
            default => new GatewayResult(AttemptStatus::Failed, providerReference: $checkoutId, raw: $raw),
        };
    }

    /**
     * STK Query carries no amount or receipt. Prefer the callback's; otherwise the amount we asked for,
     * which the payer cannot change on the prompt.
     *
     * @param  array<string, mixed>|null  $callback
     * @param  array<string, mixed>  $raw
     */
    private static function success(?array $callback, int $requestedMinor, ?string $checkoutId, array $raw): GatewayResult
    {
        $fromCallback = is_int($callback['amount_minor'] ?? null);

        return new GatewayResult(
            AttemptStatus::Succeeded,
            $fromCallback ? $callback['amount_minor'] : $requestedMinor,
            'KES',
            $checkoutId,
            is_string($callback['receipt'] ?? null) ? $callback['receipt'] : null,
            $raw + ['amount_source' => $fromCallback ? 'callback' : 'requested'],
        );
    }
}
