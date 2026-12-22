<?php

declare(strict_types=1);

namespace App\Webhooks\Inbound;

use App\Models\PaymentAttempt;
use App\Models\ProviderEvent;
use App\Payments\Actions\ReconcileAttempt;
use App\Payments\Exceptions\ProviderUnavailable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Throwable;

/** Handles one stored provider event. The event is a hint: the provider is asked for the truth. */
final class ProcessProviderEvent implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    public function __construct(private readonly int $eventId) {}

    /** @return list<int> */
    public function backoff(): array
    {
        return [60, 300, 900, 3600];
    }

    public function handle(ReconcileAttempt $reconcile): void
    {
        $claimed = ProviderEvent::query()->whereKey($this->eventId)->whereIn('status', ['received', 'failed'])
            ->where('signature_valid', true)->update(['error' => null, 'status' => 'processing']);
        if ($claimed !== 1) {
            return;
        }
        $event = ProviderEvent::query()->findOrFail($this->eventId);
        try {
            $attempt = $this->findAttempt($event);
            if ($attempt === null) {
                // Not a charge we started (another product on the same Paystack account, or an event we do not use).
                $event->update(['error' => null, 'status' => 'ignored', 'processed_at' => now()]);

                return;
            }
            if ($reconcile->handle($attempt) === null) {
                throw new ProviderUnavailable('Provider could not be reached; will retry.');
            }
            $event->update(['error' => null, 'status' => 'processed', 'processed_at' => now()]);
        } catch (Throwable $e) {
            $event->update(['error' => mb_substr($e->getMessage(), 0, 500), 'status' => 'failed']);

            throw $e;   // the queue retries with backoff; a failed row can be claimed again
        }
    }

    private function findAttempt(ProviderEvent $event): ?PaymentAttempt
    {
        $payload = json_decode($event->raw_body, true);
        $data = is_array($payload) && is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $reference = $data['reference'] ?? null;
        if (! is_string($reference) || ($payload['event'] ?? null) !== 'charge.success') {
            return null;
        }

        return PaymentAttempt::query()->where('provider_connection_id', $event->provider_connection_id)
            ->where('provider_reference', $reference)->first();
    }

    public function failed(Throwable $e): void
    {
        ProviderEvent::query()->whereKey($this->eventId)->update(['error' => mb_substr($e->getMessage(), 0, 500), 'status' => 'failed']);
    }
}
