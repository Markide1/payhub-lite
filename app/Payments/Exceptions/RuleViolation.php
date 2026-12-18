<?php

declare(strict_types=1);

namespace App\Payments\Exceptions;

use DomainException;

/** A business rule refused the request. Carries the API error code and HTTP status. */
final class RuleViolation extends DomainException
{
    /** @param array<string, list<string>> $fields */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $httpStatus = 422,
        public readonly array $fields = [],
    ) {
        parent::__construct($message);
    }

    public static function idempotencyConflict(): self
    {
        return new self('idempotency_conflict', 'This Idempotency-Key was already used with a different request body.', 409);
    }
}
