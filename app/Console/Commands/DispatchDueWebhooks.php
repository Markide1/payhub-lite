<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\WebhookDelivery;
use App\Webhooks\Outbound\DeliverWebhook;
use Illuminate\Console\Command;

final class DispatchDueWebhooks extends Command
{
    protected $signature = 'webhooks:dispatch';

    protected $description = 'Queue deliveries that are due (new, or waiting for a retry).';

    public function handle(): int
    {
        $ids = WebhookDelivery::query()
            ->whereIn('status', ['pending', 'failed'])
            ->where('next_attempt_at', '<=', now())
            ->orderBy('next_attempt_at')->limit(100)->pluck('id');

        foreach ($ids as $id) {
            DeliverWebhook::dispatch($id);
        }
        $this->info("Queued {$ids->count()} delivery(ies).");

        return self::SUCCESS;
    }
}
