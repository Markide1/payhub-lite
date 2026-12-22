<?php

declare(strict_types=1);

namespace App\Payments\Jobs;

use App\Models\PaymentAttempt;
use App\Payments\Actions\ReconcileAttempt;
use App\Payments\Enums\AttemptStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** Re-checks every open attempt of one payment with the provider. Queued when the payer returns from checkout. */
final class ReconcilePayment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 1;

    public function __construct(private readonly int $paymentId) {}

    public function handle(ReconcileAttempt $reconcile): void
    {
        $open = PaymentAttempt::query()->where('payment_id', $this->paymentId)
            ->whereIn('status', [AttemptStatus::Initiated->value, AttemptStatus::PendingPayer->value])->get();
        foreach ($open as $attempt) {
            $reconcile->handle($attempt);
        }
    }
}
