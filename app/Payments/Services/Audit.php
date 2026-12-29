<?php

declare(strict_types=1);

namespace App\Payments\Services;

use App\Models\AuditLog;

/** One line to write an audit row. Never pass secrets in $data: only names, ids and reasons. */
final class Audit
{
    /** @param array<string, mixed> $data */
    public static function record(?int $actorId, string $action, string $subjectType, ?int $subjectId, array $data = []): void
    {
        AuditLog::create([
            'actor_id' => $actorId, 'action' => $action, 'subject_type' => $subjectType, 'subject_id' => $subjectId,
            'ip' => request()->ip(), 'user_agent' => mb_substr((string) request()->userAgent(), 0, 255), 'data' => $data,
        ]);
    }
}
