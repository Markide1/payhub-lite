<?php

declare(strict_types=1);

namespace App\Webhooks\Outbound;

use App\Http\Api\PaymentPresenter;
use App\Models\Payment;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Payments\Enums\PaymentStatus;
use Illuminate\Support\Str;

/** Writes delivery rows inside the transition's transaction, then queues the sends after commit. */
final class WebhookOutbox
{
    /** @return list<WebhookDelivery> */
    public function record(Payment $payment, PaymentStatus $to): array
    {
        $type = WebhookEventType::forStatus($to);
        if ($type === null) {
            return [];
        }
        $endpoints = WebhookEndpoint::query()
            ->where('merchant_id', $payment->merchant_id)
            ->where('mode', $payment->mode->value)
            ->where('enabled', true)
            ->get()
            ->filter(fn (WebhookEndpoint $e) => $e->events === null || in_array($type, $e->events, true));

        $created = [];
        foreach ($endpoints as $endpoint) {
            $eventId = 'evt_'.strtolower((string) Str::ulid());
            $delivery = WebhookDelivery::create([
                'webhook_endpoint_id' => $endpoint->id,
                'payment_id' => $payment->id,
                'event_id' => $eventId,
                'event_type' => $type,
                'payload' => WebhookPayload::build(
                    $eventId, $type, $payment->mode->value, now()->utc()->toIso8601ZuluString(), PaymentPresenter::toArray($payment),
                ),
                'next_attempt_at' => now(),
            ]);
            DeliverWebhook::dispatch($delivery->id)->afterCommit();
            $created[] = $delivery;
        }

        return $created;
    }
}
