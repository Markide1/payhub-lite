<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\AuditLog;
use App\Models\PaymentEvent;
use App\Models\ProviderConnection;
use App\Models\TillStatementImport;
use App\Models\TillTransaction;
use App\Payments\Enums\ActorType;
use App\Payments\Enums\Provider;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Gateways\TillManual\StatementFormatException;
use App\Payments\Gateways\TillManual\StatementParser;
use App\Payments\Gateways\TillManual\StatementRow;
use App\Payments\Services\PhoneHasher;
use App\Payments\Services\PhoneNormalizer;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

final class ImportStatement
{
    public function __construct(private readonly MatchStatement $matcher) {}

    public function handle(ProviderConnection $connection, string $path, ?int $userId): TillStatementImport
    {
        if ($connection->provider !== Provider::TillManual) {
            throw new RuleViolation('method_unavailable', 'Only manual Till connections take statements.', 422);
        }
        $size = is_file($path) ? filesize($path) : false;
        if ($size === false || $size > (int) config('payhub.till.max_statement_bytes')) {
            throw new RuleViolation('statement_unreadable', 'The file is missing or larger than the allowed size.', 422);
        }
        $content = (string) file_get_contents($path);
        $sha = hash('sha256', $content);
        try {
            $parsed = StatementParser::parse($content, (string) config('payhub.till.timezone'));
        } catch (StatementFormatException $e) {
            throw new RuleViolation('statement_unreadable', $e->getMessage(), 422);
        }
        if (count($parsed->rows) > (int) config('payhub.till.max_statement_rows')) {
            throw new RuleViolation('statement_too_large', 'The statement has more rows than allowed.', 422);
        }
        $this->clearEmptyAttempt($connection, $sha);
        try {
            $import = TillStatementImport::create([
                'provider_connection_id' => $connection->id, 'file_sha256' => $sha, 'original_name' => mb_substr(basename($path), 0, 190),
                'storage_path' => "statements/{$connection->public_id}/{$sha}.csv", 'uploaded_by' => $userId,
                'rows_total' => count($parsed->rows), 'status' => 'pending',
            ]);
        } catch (UniqueConstraintViolationException) {
            $earlier = TillStatementImport::query()->where('provider_connection_id', $connection->id)->where('file_sha256', $sha)->first();
            $when = $earlier?->created_at?->setTimezone((string) config('payhub.till.timezone'))->format('j M Y, H:i') ?? 'earlier';
            throw new RuleViolation('duplicate_statement', "This exact file was already imported on {$when}. Nothing was changed.", 409);
        }
        Storage::disk('local')->put($import->storage_path, $content);
        $new = $this->store($import, $connection, $parsed->rows);
        $this->flagReversals($connection, $parsed->rows);
        $import->update(['rows_new' => $new, 'status' => 'parsed']);
        $settled = $this->matcher->forImport($import);
        AuditLog::create([
            'actor_id' => $userId, 'action' => 'till.statement_imported', 'subject_type' => 'till_statement_import', 'subject_id' => $import->id,
            'data' => ['rows' => count($parsed->rows), 'new' => $new, 'settled' => $settled, 'skipped' => $parsed->skipped, 'unreadable_rows' => count($parsed->errors)],
        ]);

        return $import->refresh();
    }

    /** @param list<StatementRow> $rows */
    private function store(TillStatementImport $import, ProviderConnection $connection, array $rows): int
    {
        $hasher = null;
        $new = 0;
        foreach (array_chunk($rows, 500) as $chunk) {
            $records = [];
            foreach ($chunk as $r) {
                $hash = null;
                if ($r->phone !== null) {
                    $hasher ??= app(PhoneHasher::class);
                    $hash = $hasher->hash($r->phone);
                }
                $records[] = [
                    'till_statement_import_id' => $import->id, 'provider_connection_id' => $connection->id,
                    'receipt_reference' => $r->receipt, 'amount_minor' => $r->amountMinor, 'paid_at' => $r->paidAtUtc->format('Y-m-d H:i:s'),
                    'payer_phone_hash' => $hash,
                    'payer_phone_masked' => $r->phone !== null ? PhoneNormalizer::mask($r->phone) : $r->phoneMasked,
                    'raw_row' => json_encode($r->raw), 'match_status' => $r->reversal ? 'reversed' : 'unmatched',
                    'created_at' => now(), 'updated_at' => now(),
                ];
            }
            $new += DB::table('till_transactions')->insertOrIgnore($records);
        }

        return $new;
    }

    /**
     * A reversal row points at the receipt it undoes. If that payment was already settled we cannot un-succeed it,
     * so a visible event is recorded for the operator. If it was not settled, the original row is closed.
     *
     * @param  list<StatementRow>  $rows
     */
    private function flagReversals(ProviderConnection $connection, array $rows): void
    {
        foreach ($rows as $r) {
            $original = $r->reversal && $r->linkedReceipt !== null
                ? TillTransaction::query()->where('provider_connection_id', $connection->id)->where('receipt_reference', $r->linkedReceipt)->first()
                : null;
            if ($original === null || $original->match_status === 'reversed') {
                continue;
            }
            $paymentId = $original->matched_attempt_id === null ? null : $original->attempt?->payment_id;
            if ($paymentId === null) {
                $original->update(['match_status' => 'reversed']);
            } elseif (! PaymentEvent::query()->where('payment_id', $paymentId)->where('type', 'till_reversal_detected')->exists()) {
                PaymentEvent::create(['payment_id' => $paymentId, 'type' => 'till_reversal_detected', 'actor_type' => ActorType::System, 'data' => ['receipt' => $r->linkedReceipt, 'reversal_receipt' => $r->receipt]]);
            }
        }
    }

    /** A record with no rows was left by an earlier attempt that read nothing. It must not block the file forever. */
    private function clearEmptyAttempt(ProviderConnection $connection, string $sha): void
    {
        TillStatementImport::query()
            ->where('provider_connection_id', $connection->id)
            ->where('file_sha256', $sha)
            ->where('rows_total', 0)
            ->delete();
    }
}
