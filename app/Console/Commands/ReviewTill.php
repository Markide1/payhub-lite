<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Payment;
use App\Models\ProviderConnection;
use App\Models\TillTransaction;
use App\Payments\Actions\TillSuggestions;
use App\Payments\Enums\PaymentStatus as S;
use Illuminate\Console\Command;

/** Everything on the Till side that needs a human, in one place. */
final class ReviewTill extends Command
{
    protected $signature = 'till:review {connection? : limit to one connection (pcn_...)}';

    protected $description = 'List statement rows and claims that need a decision.';

    public function handle(TillSuggestions $suggestions): int
    {
        $connection = $this->argument('connection') ? ProviderConnection::query()->where('public_id', $this->argument('connection'))->first() : null;
        if ($this->argument('connection') && $connection === null) {
            $this->error('No such connection.');

            return self::FAILURE;
        }
        $rows = TillTransaction::query()->whereIn('match_status', ['unmatched', 'ambiguous'])
            ->when($connection, fn ($q) => $q->where('provider_connection_id', $connection?->id))->orderBy('paid_at')->get();

        $this->line('<info>Statement rows nobody has claimed</info>');
        $this->table(['Row', 'Receipt', 'KES', 'Paid (UTC)', 'Status', 'Phone', 'Could be payment'], $rows->map(fn (TillTransaction $r) => [
            $r->id, $r->receipt_reference, number_format($r->amount_minor / 100, 2), $r->paid_at->format('Y-m-d H:i'), $r->match_status,
            $r->payer_phone_masked ?? '-', $suggestions->for($r)->pluck('public_id')->implode(', ') ?: '-',
        ])->all());

        $waiting = Payment::query()->where('status', S::AwaitingReconciliation->value)
            ->when($connection, fn ($q) => $q->where('provider_connection_id', $connection?->id))->with('attempts')->get();
        $this->line('<info>Claims waiting for a statement row</info>');
        $this->table(['Payment', 'KES', 'Receipt claimed', 'Waiting since'], $waiting->map(fn (Payment $p) => [
            $p->public_id, number_format($p->amount_minor / 100, 2), $p->attempts->pluck('receipt_reference')->filter()->implode(', ') ?: '-', $p->updated_at?->format('Y-m-d H:i') ?? '-',
        ])->all());

        $review = Payment::query()->where('status', S::RequiresReview->value)
            ->when($connection, fn ($q) => $q->where('provider_connection_id', $connection?->id))->get();
        $this->line('<info>Payments under review (resolve with payments:resolve)</info>');
        $this->table(['Payment', 'KES', 'Updated'], $review->map(fn (Payment $p) => [$p->public_id, number_format($p->amount_minor / 100, 2), $p->updated_at?->format('Y-m-d H:i') ?? '-'])->all());

        return self::SUCCESS;
    }
}
