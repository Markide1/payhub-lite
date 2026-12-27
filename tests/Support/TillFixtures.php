<?php

namespace Tests\Support;

use App\Models\Payment;
use App\Models\ProviderConnection;
use App\Models\TillStatementImport;
use App\Models\TillTransaction;
use App\Models\User;
use App\Payments\Actions\ClaimTillPayment;

final class TillFixtures
{
    public const SAMPLE = 'tests/fixtures/till/sample-statement.csv';

    public static function connection(array $o = []): ProviderConnection
    {
        return Make::connection(Make::merchant(), $o + ['till_number' => '5123456', 'status' => 'verified']);
    }

    public static function user(): User
    {
        return User::factory()->create();
    }

    /** A payment that the payer has already claimed with a receipt code. */
    public static function claimed(ProviderConnection $c, string $receipt, int $amountMinor = 150000, string $phone = '0712345678'): Payment
    {
        $payment = Make::payment($c, ['amount_minor' => $amountMinor]);
        app(ClaimTillPayment::class)->handle($payment, $receipt, $phone);

        return $payment->refresh();
    }

    /** A statement row created directly, without going through the importer. */
    public static function row(ProviderConnection $c, string $receipt, int $amountMinor = 150000, array $o = []): TillTransaction
    {
        $import = TillStatementImport::create([
            'provider_connection_id' => $c->id, 'file_sha256' => hash('sha256', uniqid('', true)), 'original_name' => 'x.csv',
            'storage_path' => 'statements/x.csv', 'rows_total' => 1, 'rows_new' => 1, 'status' => 'parsed',
        ]);

        return TillTransaction::create($o + [
            'till_statement_import_id' => $import->id, 'provider_connection_id' => $c->id, 'receipt_reference' => $receipt,
            'amount_minor' => $amountMinor, 'paid_at' => now(), 'match_status' => 'unmatched',
        ])->refresh();
    }

    public static function csv(string $body): string
    {
        $path = sys_get_temp_dir().'/payhub-'.uniqid('', true).'.csv';
        file_put_contents($path, $body);

        return $path;
    }

    public static function sample(): string
    {
        return base_path(self::SAMPLE);
    }
}
