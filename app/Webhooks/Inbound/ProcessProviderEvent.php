<?php

declare(strict_types=1);

namespace App\Webhooks\Inbound;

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

    public function handle(ReconcileAttempt $reconcile, EventAttemptFinder $finder, DarajaCallbackRecorder $recorder): void
    {
        $claimed = ProviderEvent::query()->whereKey($this->eventId)->whereIn('status', ['received', 'failed'])
            ->where('signature_valid', true)->update(['error' => null, 'status' => 'processing']);
        if ($claimed !== 1) {
            return;
        }
        $event = ProviderEvent::query()->findOrFail($this->eventId);
        try {
            $attempt = $finder->find($event);
            if ($attempt === null) {
                // Not a charge we started (another product on the same account, or an event type we do not use).
                $event->update(['error' => null, 'status' => 'ignored', 'processed_at' => now()]);

                return;
            }
            if ($event->provider === 'daraja_stk') {
                $recorder->record($attempt, $event);
                $attempt->refresh();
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

    public function failed(Throwable $e): void
    {
        ProviderEvent::query()->whereKey($this->eventId)->update(['error' => mb_substr($e->getMessage(), 0, 500), 'status' => 'failed']);
    }
}
