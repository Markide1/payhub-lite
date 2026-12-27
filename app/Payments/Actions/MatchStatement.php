<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\PaymentAttempt;
use App\Models\TillStatementImport;
use App\Models\TillTransaction;
use App\Payments\Data\GatewayResult;
use App\Payments\Enums\ApplyOutcome;
use App\Payments\Enums\AttemptStatus;
use App\Payments\Enums\Channel;

/** Links statement rows to payer claims. A row only ever settles a payment when the receipt code AND the amount agree. */
final class MatchStatement
{
    public function __construct(
        private readonly ApplyProviderResult $apply,
        private readonly TillSuggestions $suggestions,
    ) {}

    public function forImport(TillStatementImport $import): int
    {
        $settled = 0;
        $import->transactions()->where('match_status', 'unmatched')->orderBy('id')->each(function (TillTransaction $row) use (&$settled): void {
            $settled += $this->matchRow($row) ? 1 : 0;
        });

        return $settled;
    }

    /** Called right after a payer claims a receipt, because the statement may already contain it. */
    public function forAttempt(PaymentAttempt $attempt): bool
    {
        $row = TillTransaction::query()
            ->where('provider_connection_id', $attempt->provider_connection_id)
            ->where('receipt_reference', $attempt->receipt_reference)
            ->whereIn('match_status', ['unmatched', 'ambiguous'])->whereNull('matched_attempt_id')->first();

        return $row !== null && $this->matchRow($row);
    }

    public function matchRow(TillTransaction $row): bool
    {
        if ($row->match_status !== 'unmatched') {
            return false;
        }
        if ($this->reversedLater($row)) {
            $row->update(['match_status' => 'reversed']);

            return false;
        }
        $attempt = PaymentAttempt::query()
            ->where('provider_connection_id', $row->provider_connection_id)->where('channel', Channel::TillManual->value)
            ->where('receipt_reference', $row->receipt_reference)->where('status', AttemptStatus::Claimed->value)->first();
        if ($attempt !== null) {
            return $this->settle($row, $attempt);
        }
        if ($this->suggestions->for($row)->count() > 1) {
            $row->update(['match_status' => 'ambiguous']);   // several payments fit, so a human must choose
        }

        return false;
    }

    private function settle(TillTransaction $row, PaymentAttempt $attempt): bool
    {
        $amount = (int) $row->amount_minor;
        $outcome = $this->apply->handle($attempt, GatewayResult::success($amount, $row->receipt_reference, $row->receipt_reference));
        $matched = $outcome === ApplyOutcome::Succeeded;
        // A row linked to an attempt under review stays "ambiguous": the claim exists but a person has to decide.
        $row->update(['match_status' => $matched ? 'matched' : 'ambiguous', 'matched_attempt_id' => $attempt->id, 'decided_at' => now()]);

        return $matched;
    }

    /** A reversal row that points at this receipt may have been imported before this row was. */
    private function reversedLater(TillTransaction $row): bool
    {
        return TillTransaction::query()->where('provider_connection_id', $row->provider_connection_id)
            ->where('match_status', 'reversed')->where('raw_row->linked', $row->receipt_reference)->exists();
    }
}
