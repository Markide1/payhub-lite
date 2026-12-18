<?php

declare(strict_types=1);

namespace App\Payments\Services;

use InvalidArgumentException;

/** Integer minor units only. No floats anywhere in money handling. */
final readonly class Money
{
    private function __construct(public int $minor, public string $currency) {}

    public static function minor(int $minor, string $currency = 'KES'): self
    {
        if ($minor < 0) {
            throw new InvalidArgumentException('Money cannot be negative.');
        }

        return new self($minor, strtoupper($currency));
    }

    /** Parse a decimal string such as "1500", "1500.5" or "1500.50" without using floats. */
    public static function parse(string $decimal, string $currency = 'KES'): self
    {
        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', trim($decimal), $m)) {
            throw new InvalidArgumentException("Invalid amount: {$decimal}");
        }
        $cents = str_pad($m[2] ?? '0', 2, '0');

        return self::minor(((int) $m[1]) * 100 + (int) $cents, $currency);
    }

    /** M-PESA channels only accept whole shillings. */
    public function isWholeUnits(): bool
    {
        return $this->minor % 100 === 0;
    }

    public function equals(self $other): bool
    {
        return $this->minor === $other->minor && $this->currency === $other->currency;
    }

    public function format(): string
    {
        $whole = number_format(intdiv($this->minor, 100));
        $cents = str_pad((string) ($this->minor % 100), 2, '0', STR_PAD_LEFT);

        return "{$this->currency} {$whole}.{$cents}";
    }
}
