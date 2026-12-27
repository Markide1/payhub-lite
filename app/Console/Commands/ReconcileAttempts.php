<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\PaymentAttempt;
use App\Payments\Actions\ReconcileAttempt;
use App\Payments\Enums\AttemptStatus;
use App\Payments\Enums\Provider;
use Illuminate\Console\Command;
use Throwable;

final class ReconcileAttempts extends Command
{
    protected $signature = 'payments:reconcile';

    protected $description = 'Ask providers about open attempts, so a lost callback never leaves a payment stuck.';

    public function handle(ReconcileAttempt $reconcile): int
    {
        // Attempts stay open for 24 hours, even after the payment expired, so late money is found and reviewed.
        $attempts = PaymentAttempt::query()
            ->whereIn('status', [AttemptStatus::Initiated->value, AttemptStatus::PendingPayer->value])
            ->where('created_at', '>', now()->subDay())->where('created_at', '<', now()->subMinute())
            ->where(fn ($q) => $q->whereNull('verified_at')->orWhere('verified_at', '<', now()->subMinutes(2)))
            ->whereHas('connection', fn ($q) => $q->whereIn('provider', [Provider::Paystack->value, Provider::DarajaStk->value]))
            ->orderBy('id')->limit(200)->get();

        $checked = 0;
        foreach ($attempts as $attempt) {
            try {
                $reconcile->handle($attempt);
                $checked++;
            } catch (Throwable $e) {
                report($e);   // one bad attempt must not stop the rest
            }
        }
        $this->info("Checked {$checked} attempt(s).");

        return self::SUCCESS;
    }
}
