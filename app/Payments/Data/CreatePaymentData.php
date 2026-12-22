<?php

declare(strict_types=1);

namespace App\Payments\Data;

final readonly class CreatePaymentData
{
    /** @param array<string, mixed> $metadata */
    public function __construct(
        public int $amountMinor,
        public string $currency,
        public string $connection,
        public ?string $merchantReference = null,
        public ?string $description = null,
        public ?string $payerName = null,
        public ?string $payerEmail = null,
        public ?string $payerPhone = null,
        public ?string $returnUrl = null,
        public array $metadata = [],
    ) {}

    /** @param array<string, mixed> $v validated request input */
    public static function fromArray(array $v): self
    {
        $payer = is_array($v['payer'] ?? null) ? $v['payer'] : [];

        return new self(
            amountMinor: (int) $v['amount'],
            currency: strtoupper((string) $v['currency']),
            connection: (string) $v['connection'],
            merchantReference: self::str($v['merchant_reference'] ?? null),
            description: self::str($v['description'] ?? null),
            payerName: self::str($payer['name'] ?? null),
            payerEmail: self::str($payer['email'] ?? null),
            payerPhone: self::str($payer['phone'] ?? null),
            returnUrl: self::str($v['return_url'] ?? null),
            metadata: is_array($v['metadata'] ?? null) ? $v['metadata'] : [],
        );
    }

    /**
     * Canonical form used for the idempotency fingerprint.
     *
     * @return array<string, mixed>
     */
    public function canonical(): array
    {
        return [
            'amount' => $this->amountMinor, 'currency' => $this->currency, 'connection' => $this->connection,
            'merchant_reference' => $this->merchantReference, 'description' => $this->description,
            'payer' => ['name' => $this->payerName, 'email' => $this->payerEmail, 'phone' => $this->payerPhone],
            'return_url' => $this->returnUrl, 'metadata' => $this->metadata,
        ];
    }

    private static function str(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
