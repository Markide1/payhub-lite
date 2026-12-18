<?php

declare(strict_types=1);

namespace App\Payments\Data;

use App\Payments\Enums\AttemptStatus;

/** A provider's answer, already verified server-side by the gateway. Never built from a raw callback. */
final readonly class GatewayResult
{
    /** @param array<string, mixed> $raw redacted provider response */
    public function __construct(
        public AttemptStatus $status,
        public ?int $amountMinor = null,
        public ?string $currency = null,
        public ?string $providerReference = null,
        public ?string $receiptReference = null,
        public array $raw = [],
    ) {}

    public static function success(int $amountMinor, string $providerReference, ?string $receipt = null, string $currency = 'KES'): self
    {
        return new self(AttemptStatus::Succeeded, $amountMinor, $currency, $providerReference, $receipt);
    }

    public static function failed(AttemptStatus $as = AttemptStatus::Failed): self
    {
        return new self($as);
    }

    public static function pending(): self
    {
        return new self(AttemptStatus::PendingPayer);
    }
}
