<?php

use App\Models\AuditLog;
use App\Models\PaymentEvent;
use App\Models\TillStatementImport;
use App\Models\TillTransaction;
use App\Payments\Actions\ImportStatement;
use App\Payments\Enums\AttemptStatus as A;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Enums\Provider;
use App\Payments\Exceptions\RuleViolation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Make;
use Tests\Support\TillFixtures as T;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['payhub.phone_hash_key' => str_repeat('k', 64)]);
    Storage::fake('local');
});

function importSample($connection, ?int $user = null)
{
    return app(ImportStatement::class)->handle($connection, T::sample(), $user ?? T::user()->id);
}

function statuses(): array
{
    return TillTransaction::orderBy('id')->pluck('match_status', 'receipt_reference')->all();
}

it('imports the statement, settles the claim and closes the reversed rows', function () {
    $connection = T::connection();
    $payment = T::claimed($connection, 'RLK1AB2CD3');

    $import = importSample($connection);

    expect($import->status)->toBe('parsed');
    expect($import->rows_total)->toBe(3);
    expect($import->rows_new)->toBe(3);
    expect(statuses())->toBe(['RLK1AB2CD3' => 'matched', 'RLK2EF4GH5' => 'reversed', 'RLK5QR0ST1' => 'reversed']);
    expect($payment->refresh()->status)->toBe(S::Succeeded);
    expect($payment->attempts()->firstOrFail()->status)->toBe(A::Succeeded);
    Storage::disk('local')->assertExists($import->storage_path);
    expect(AuditLog::where('action', 'till.statement_imported')->count())->toBe(1);
});

it('keeps no full phone number in the stored rows', function () {
    importSample(T::connection());

    $stored = DB::table('till_transactions')->get();
    expect(str_contains(json_encode($stored), '254712345678'))->toBeFalse();
    $first = TillTransaction::where('receipt_reference', 'RLK1AB2CD3')->firstOrFail();
    expect($first->payer_phone_masked)->toBe('2547*****678');
    expect($first->payer_phone_hash)->toMatch('/^[0-9a-f]{64}$/');
});

it('refuses the same file twice and ignores rows it already has from another file', function () {
    $connection = T::connection();
    importSample($connection);

    expect(fn () => importSample($connection))->toThrow(RuleViolation::class, 'already imported');

    $again = app(ImportStatement::class)->handle($connection, T::csv(file_get_contents(T::sample())."\n"), T::user()->id);
    expect($again->rows_new)->toBe(0);
    expect(TillTransaction::count())->toBe(3);
});

it('refuses files it cannot read, that are too big, or for the wrong kind of connection', function () {
    $connection = T::connection();
    $user = T::user()->id;

    expect(fn () => app(ImportStatement::class)->handle($connection, T::csv("Foo,Bar\n1,2\n"), $user))->toThrow(RuleViolation::class, 'No header row');
    expect(fn () => app(ImportStatement::class)->handle($connection, '/nonexistent/file.csv', $user))->toThrow(RuleViolation::class);

    config(['payhub.till.max_statement_bytes' => 10]);
    expect(fn () => importSample($connection, $user))->toThrow(RuleViolation::class);
    config(['payhub.till.max_statement_bytes' => 5 * 1024 * 1024, 'payhub.till.max_statement_rows' => 1]);
    expect(fn () => importSample($connection, $user))->toThrow(RuleViolation::class);

    $paystack = Make::connection(Make::merchant(), ['provider' => Provider::Paystack]);
    expect(fn () => app(ImportStatement::class)->handle($paystack, T::sample(), $user))->toThrow(RuleViolation::class);
});

it('sends a claim to review when the receipt is on the statement for a different amount', function () {
    $connection = T::connection();
    $payment = T::claimed($connection, 'RLK1AB2CD3', 100000);

    importSample($connection);

    expect($payment->refresh()->status)->toBe(S::RequiresReview);
    expect(statuses()['RLK1AB2CD3'])->toBe('ambiguous');
    expect($payment->attempts()->firstOrFail()->status)->toBe(A::Review);
});

it('marks several equally good payments as ambiguous instead of guessing', function () {
    $connection = T::connection();
    // Created before the statement's payment time (2026-12-20), as real payments would have been.
    Make::payment($connection, ['amount_minor' => 150000, 'created_at' => '2026-12-19 08:00:00']);
    Make::payment($connection, ['amount_minor' => 150000, 'created_at' => '2026-12-19 09:00:00']);

    importSample($connection);

    expect(statuses()['RLK1AB2CD3'])->toBe('ambiguous');
});

it('flags a reversal of a payment that was already settled, once only', function () {
    $connection = T::connection();
    $payment = T::claimed($connection, 'RLK1AB2CD3');
    importSample($connection);
    $reversal = "Receipt No.,Completion Time,Details,Transaction Status,Paid In,Withdrawn,Other Party Info,Linked Transaction ID\n"
        ."RLK9XX9XX9,2026-12-22 10:00:00,Reversal of transaction RLK1AB2CD3,Completed,,1500.00,2547*****678 - JANE DOE,RLK1AB2CD3\n";

    app(ImportStatement::class)->handle($connection, T::csv($reversal), T::user()->id);
    app(ImportStatement::class)->handle($connection, T::csv($reversal."\n"), T::user()->id);

    expect(PaymentEvent::where('payment_id', $payment->id)->where('type', 'till_reversal_detected')->count())->toBe(1);
    expect($payment->refresh()->status)->toBe(S::Succeeded);   // a settled payment is never silently undone
    expect(statuses()['RLK1AB2CD3'])->toBe('matched');
});

it('does not match a row that a reversal already closed, even if the original arrives later', function () {
    $connection = T::connection();
    $reversalFirst = "Receipt No.,Completion Time,Details,Paid In,Withdrawn,Linked Transaction ID\n"
        ."RLK9XX9XX9,2026-12-22 10:00:00,Reversal of transaction RLK7AA7AA7,,100.00,RLK7AA7AA7\n";
    app(ImportStatement::class)->handle($connection, T::csv($reversalFirst), T::user()->id);
    $original = "Receipt No.,Completion Time,Details,Paid In\nRLK7AA7AA7,2026-12-20 10:00:00,Customer Payment,100.00\n";
    $payment = T::claimed($connection, 'RLK7AA7AA7', 10000);

    app(ImportStatement::class)->handle($connection, T::csv($original), T::user()->id);

    expect(statuses()['RLK7AA7AA7'])->toBe('reversed');
    expect($payment->refresh()->status)->toBe(S::AwaitingReconciliation);
});

it('records who imported it', function () {
    $user = T::user();
    $import = importSample(T::connection(), $user->id);

    expect(TillStatementImport::findOrFail($import->id)->uploaded_by)->toBe($user->id);
    expect(AuditLog::where('action', 'till.statement_imported')->firstOrFail()->actor_id)->toBe($user->id);
});
