<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\AuditLog;
use App\Models\TillTransaction;
use App\Payments\Exceptions\ReasonRequired;
use App\Payments\Exceptions\RuleViolation;

/** Marks a statement row as not ours, for example a sale that never went through Payhub. */
final class IgnoreTillRow
{
    public function handle(TillTransaction $row, int $userId, string $reason): void
    {
        if (trim($reason) === '') {
            throw new ReasonRequired('A written reason is required.');
        }
        if (! in_array($row->match_status, ['unmatched', 'ambiguous'], true) || $row->matched_attempt_id !== null) {
            throw new RuleViolation('invalid_state', 'This statement row is already settled or closed.', 409);
        }
        $row->update(['match_status' => 'ignored', 'decided_by' => $userId, 'decided_at' => now()]);
        AuditLog::create([
            'actor_id' => $userId, 'action' => 'till.row_ignored', 'subject_type' => 'till_transaction', 'subject_id' => $row->id,
            'data' => ['receipt' => $row->receipt_reference, 'reason' => $reason],
        ]);
    }
}
