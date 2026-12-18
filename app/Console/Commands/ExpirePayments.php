<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Payment;
use App\Payments\Data\TransitionContext;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Exceptions\ConcurrentTransition;
use App\Payments\Exceptions\InvalidTransition;
use App\Payments\Services\StateMachine;
use Illuminate\Console\Command;

final class ExpirePayments extends Command
{
    protected $signature = 'payments:expire';

    protected $description = 'Expire payments past their expiry time (pending ones after a grace period).';

    public function handle(StateMachine $machine): int
    {
        $now = now();
        $grace = $now->copy()->subMinutes((int) config('payhub.expiry_grace_minutes', 10));
        $expired = 0;

        Payment::query()
            ->where(fn ($q) => $q
                ->where(fn ($w) => $w->whereIn('status', [S::Created->value, S::Failed->value, S::AwaitingReconciliation->value])->where('expires_at', '<', $now))
                ->orWhere(fn ($w) => $w->where('status', S::Pending->value)->where('expires_at', '<', $grace)))
            ->chunkById(100, function ($payments) use ($machine, &$expired): void {
                foreach ($payments as $payment) {
                    try {
                        $machine->transition($payment, S::Expired, TransitionContext::system('expired'));
                        $expired++;
                    } catch (ConcurrentTransition|InvalidTransition) {
                        // Someone else moved it first. Leave it.
                    }
                }
            });

        $this->info("Expired {$expired} payment(s).");

        return self::SUCCESS;
    }
}
