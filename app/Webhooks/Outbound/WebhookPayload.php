<?php

declare(strict_types=1);

namespace App\Webhooks\Outbound;

final class WebhookPayload
{
    /**
     * @param  array<string, mixed>  $payment
     * @return array<string, mixed>
     */
    public static function build(string $eventId, string $type, string $mode, string $createdAtIso, array $payment): array
    {
        return [
            'id' => $eventId,
            'type' => $type,
            'created_at' => $createdAtIso,
            'mode' => $mode,
            'data' => ['payment' => $payment],
        ];
    }
}
