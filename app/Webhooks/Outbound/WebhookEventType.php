<?php

declare(strict_types=1);

namespace App\Webhooks\Outbound;

use App\Payments\Enums\PaymentStatus;

final class WebhookEventType
{
    /** Merchants are told about outcomes, not about internal progress. */
    public static function forStatus(PaymentStatus $status): ?string
    {
        return match ($status) {
            PaymentStatus::Succeeded => 'payment.succeeded',
            PaymentStatus::Failed => 'payment.failed',
            PaymentStatus::Expired => 'payment.expired',
            PaymentStatus::Cancelled => 'payment.cancelled',
            PaymentStatus::RequiresReview => 'payment.requires_review',
            PaymentStatus::Created, PaymentStatus::Pending, PaymentStatus::AwaitingReconciliation => null,
        };
    }
}
