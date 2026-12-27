<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\Payment;
use App\Models\TillTransaction;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Services\PhoneMask;
use Illuminate\Database\Eloquent\Collection;

/** Open payments that could be the one a statement row paid for: same connection and amount, right time, phone not contradicting. */
final class TillSuggestions
{
    /** @return Collection<int, Payment> */
    public function for(TillTransaction $row): Collection
    {
        $grace = (int) config('payhub.expiry_grace_minutes', 10);

        return Payment::query()
            ->where('provider_connection_id', $row->provider_connection_id)
            ->whereIn('status', [S::Created->value, S::AwaitingReconciliation->value])
            ->where('amount_minor', $row->amount_minor)
            ->where('created_at', '<=', $row->paid_at->copy()->addMinutes(5))
            ->where('expires_at', '>=', $row->paid_at->copy()->subMinutes($grace))
            ->get()
            ->filter(fn (Payment $p) => $this->phoneAgrees($row, $p))
            ->values();
    }

    /** A phone that is known on both sides must agree. When either side is unknown, the row is still a candidate. */
    private function phoneAgrees(TillTransaction $row, Payment $payment): bool
    {
        if ($row->payer_phone_hash !== null && $payment->payer_phone_hash !== null) {
            return hash_equals($row->payer_phone_hash, $payment->payer_phone_hash);
        }
        if ($row->payer_phone_masked !== null && $payment->payer_phone !== null) {
            return PhoneMask::matches($row->payer_phone_masked, $payment->payer_phone);
        }

        return true;
    }
}
