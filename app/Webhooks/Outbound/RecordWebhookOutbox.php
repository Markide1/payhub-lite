<?php

declare(strict_types=1);

namespace App\Webhooks\Outbound;

use App\Payments\Events\PaymentStatusChanged;

/** Registered by PayhubServiceProvider. Kept outside app/Listeners so it is not auto-registered twice. */
final class RecordWebhookOutbox
{
    public function __construct(private readonly WebhookOutbox $outbox) {}

    public function handle(PaymentStatusChanged $event): void
    {
        $this->outbox->record($event->payment, $event->to);
    }
}
