<?php

declare(strict_types=1);

namespace App\Webhooks\Outbound;

use App\Models\WebhookDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Http\Client\Response;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

final class DeliverWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    /** Retries are scheduled by RetrySchedule, not by the queue. */
    public int $tries = 1;

    public function __construct(private readonly int $deliveryId) {}

    public function handle(UrlGuard $guard): void
    {
        $delivery = WebhookDelivery::query()->with('endpoint')->find($this->deliveryId);
        if ($delivery === null || ! $this->claim($delivery)) {
            return;
        }
        $endpoint = $delivery->endpoint;
        if (! $endpoint->enabled) {
            $delivery->update(['attempts' => $delivery->attempts + 1, 'status' => 'dead', 'last_error' => 'endpoint_disabled', 'next_attempt_at' => null]);

            return;
        }

        $httpStatus = null;
        try {
            $response = $this->send($delivery, $guard->assertSafe($endpoint->url));
            $httpStatus = $response->status();
            $error = $response->successful() ? null : "HTTP {$httpStatus}";
        } catch (Throwable $e) {
            $error = Str::limit($e->getMessage(), 480, '');
        }
        $this->record($delivery, $httpStatus, $error);
    }

    /** Lease the row for two minutes so two workers never send the same delivery at once. */
    private function claim(WebhookDelivery $delivery): bool
    {
        return WebhookDelivery::query()
            ->whereKey($delivery->id)
            ->whereIn('status', ['pending', 'failed'])
            ->where(fn ($q) => $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now()))
            ->update(['next_attempt_at' => now()->addMinutes(2)]) === 1;
    }

    /** @param array{host: string, port: int, ip: string} $pin */
    private function send(WebhookDelivery $delivery, array $pin): Response
    {
        $body = json_encode($delivery->payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $signature = OutboundSigner::sign($delivery->endpoint->secret, $body, time());

        return Http::timeout(10)->connectTimeout(5)->withoutRedirecting()
            ->withOptions(['curl' => [CURLOPT_RESOLVE => ["{$pin['host']}:{$pin['port']}:{$pin['ip']}"]]])
            ->withHeaders(['Payhub-Signature' => $signature, 'Payhub-Event-Id' => $delivery->event_id, 'User-Agent' => 'Payhub-Webhooks/1'])
            ->withBody($body, 'application/json')
            ->post($delivery->endpoint->url);
    }

    private function record(WebhookDelivery $delivery, ?int $httpStatus, ?string $error): void
    {
        $attempts = $delivery->attempts + 1;
        if ($error === null) {
            $delivery->update(['attempts' => $attempts, 'status' => 'delivered', 'delivered_at' => now(),
                'last_http_status' => $httpStatus, 'last_error' => null, 'next_attempt_at' => null]);

            return;
        }
        $delay = RetrySchedule::delayAfter($attempts, (int) config('payhub.webhook_max_attempts', 8));
        $delivery->update(['attempts' => $attempts, 'status' => $delay === null ? 'dead' : 'failed',
            'last_http_status' => $httpStatus, 'last_error' => $error,
            'next_attempt_at' => $delay === null ? null : now()->addSeconds($delay)]);
    }
}
