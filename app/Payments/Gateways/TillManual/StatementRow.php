<?php

declare(strict_types=1);

namespace App\Payments\Gateways\TillManual;

use DateTimeImmutable;

final readonly class StatementRow
{
    /** @param array<string, string> $raw the original row with phone numbers masked */
    public function __construct(
        public string $receipt,
        public int $amountMinor,
        public DateTimeImmutable $paidAtUtc,
        public ?string $phone,
        public ?string $phoneMasked,
        public ?string $partyName,
        public bool $reversal,
        public ?string $linkedReceipt,
        public array $raw,
    ) {}
}
