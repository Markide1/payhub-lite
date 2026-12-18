<?php

declare(strict_types=1);

namespace App\Payments\Data;

use App\Payments\Enums\ActorType;

final readonly class TransitionContext
{
    /** @param array<string, mixed> $data */
    public function __construct(
        public ActorType $actor,
        public ?int $actorId = null,
        public ?string $reason = null,
        public ?int $attemptId = null,
        public array $data = [],
    ) {}

    public static function system(?string $reason = null, ?int $attemptId = null): self
    {
        return new self(ActorType::System, null, $reason, $attemptId);
    }

    /** @param array<string, mixed> $data */
    public static function provider(?int $attemptId = null, array $data = []): self
    {
        return new self(ActorType::Provider, null, null, $attemptId, $data);
    }

    public static function operator(int $userId, string $reason): self
    {
        return new self(ActorType::Operator, $userId, $reason);
    }
}
