<?php

use App\Models\ApiKey;
use App\Models\AuditLog;
use App\Models\ProviderConnection;
use App\Payments\Actions\IssueApiKey;
use App\Payments\Actions\RevokeApiKey;
use App\Payments\Actions\SaveConnectionCredentials;
use App\Payments\Actions\VerifyConnection;
use App\Payments\Enums\Mode;
use App\Payments\Enums\Provider;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Services\ApiKeyGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\Make;

uses(RefreshDatabase::class);

it('issues an API key that works once and is stored only as a hash', function () {
    $merchant = Make::merchant();
    $user = Make::user();

    $issued = app(IssueApiKey::class)->handle($merchant, Mode::Test, 'CI server', ['payments:read'], $user->id);

    expect($issued['plain'])->toMatch('/^phk_test_[0-9a-f]{40}$/');
    expect($issued['key']->key_hash)->toBe(ApiKeyGenerator::hash($issued['plain']));
    expect(ApiKey::where('key_hash', $issued['plain'])->exists())->toBeFalse();
    expect(AuditLog::where('action', 'api_key.issued')->where('actor_id', $user->id)->exists())->toBeTrue();
    expect(str_contains(json_encode(AuditLog::where('action', 'api_key.issued')->first()->data), $issued['plain']))->toBeFalse();
});

it('revokes a key once and audits the revocation', function () {
    $merchant = Make::merchant();
    $plain = Make::apiKey($merchant);
    $key = ApiKey::where('key_hash', ApiKeyGenerator::hash($plain))->firstOrFail();
    $user = Make::user();

    app(RevokeApiKey::class)->handle($key, $user->id);
    app(RevokeApiKey::class)->handle($key->refresh(), $user->id);

    expect($key->refresh()->isActive())->toBeFalse();
    expect(AuditLog::where('action', 'api_key.revoked')->count())->toBe(1);
});

it('saves Paystack credentials write-only, and blank fields keep what is stored', function () {
    $connection = Make::connection(Make::merchant(), ['provider' => Provider::Paystack, 'credentials' => ['secret_key' => 'sk_old']]);

    app(SaveConnectionCredentials::class)->handle($connection, ['secret_key' => 'sk_new', 'webhook_signing_secret' => ''], Make::user()->id);

    $fresh = ProviderConnection::find($connection->id);
    expect($fresh->credentials['secret_key'])->toBe('sk_new');
    expect(array_key_exists('webhook_signing_secret', $fresh->credentials))->toBeFalse();
    expect($fresh->status)->toBe('draft');
    expect(str_contains(json_encode(AuditLog::where('action', 'connection.credentials_changed')->first()->data), 'sk_new'))->toBeFalse();
});

it('refuses credentials for a manual Till', function () {
    $till = Make::connection(Make::merchant());

    expect(fn () => app(SaveConnectionCredentials::class)->handle($till, ['secret_key' => 'x'], Make::user()->id))
        ->toThrow(RuleViolation::class);
});

it('verifies Paystack keys: a rejected key is not verified, a working one is', function () {
    // One fake that answers by the key in the request, so the test can change the key between calls.
    Http::fake(fn ($request) => str_contains($request->header('Authorization')[0] ?? '', 'sk_good')
        ? Http::response(['status' => false, 'message' => 'Transaction reference not found'], 404)
        : Http::response(['status' => false, 'message' => 'Invalid key'], 401));

    $connection = Make::connection(Make::merchant(), ['provider' => Provider::Paystack, 'credentials' => ['secret_key' => 'sk_bad']]);
    expect(app(VerifyConnection::class)->handle($connection, Make::user()->id)['ok'])->toBeFalse();
    expect($connection->refresh()->status)->not->toBe('verified');

    $connection->update(['credentials' => ['secret_key' => 'sk_good']]);
    expect(app(VerifyConnection::class)->handle($connection, Make::user()->id)['ok'])->toBeTrue();
    expect($connection->refresh()->status)->toBe('verified');
});

it('verifies Daraja credentials by asking for a token', function () {
    $connection = Make::connection(Make::merchant(), [
        'provider' => Provider::DarajaStk, 'shortcode' => '174379',
        'credentials' => ['consumer_key' => 'ck', 'consumer_secret' => 'cs', 'passkey' => 'pk'],
    ]);
    Http::fake(['*/oauth/v1/generate*' => Http::response(['error' => 'Invalid credentials'], 400)]);

    expect(app(VerifyConnection::class)->handle($connection, Make::user()->id)['ok'])->toBeFalse();
});
