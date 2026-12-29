<?php

declare(strict_types=1);

namespace App\Payments\Actions;

use App\Models\Merchant;
use App\Models\Payment;
use App\Models\PaymentEvent;
use App\Models\ProviderConnection;
use App\Payments\Data\CreatePaymentData;
use App\Payments\Data\CreatePaymentResult;
use App\Payments\Enums\ActorType;
use App\Payments\Enums\MerchantStatus;
use App\Payments\Enums\Mode;
use App\Payments\Enums\Provider;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Services\MetadataPolicy;
use App\Payments\Services\Money;
use App\Payments\Services\PhoneHasher;
use App\Payments\Services\PhoneNormalizer;
use App\Payments\Services\RequestFingerprint;
use App\Payments\Services\ReturnUrlPolicy;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

final class CreatePayment
{
    public function handle(Merchant $merchant, Mode $mode, CreatePaymentData $data, string $idempotencyKey): CreatePaymentResult
    {
        $connection = $this->guard($merchant, $mode, $data);
        $fingerprint = RequestFingerprint::of($data->canonical());

        if ($existing = $this->find($merchant, $mode, $idempotencyKey)) {
            return $this->replay($existing, $fingerprint);
        }
        try {
            return new CreatePaymentResult($this->insert($merchant, $mode, $connection, $data, $idempotencyKey, $fingerprint), false);
        } catch (UniqueConstraintViolationException $e) {
            // Lost a race with a concurrent request carrying the same key: the unique index decided.
            if ($existing = $this->find($merchant, $mode, $idempotencyKey)) {
                return $this->replay($existing, $fingerprint);
            }
            throw $e;
        }
    }

    private function guard(Merchant $merchant, Mode $mode, CreatePaymentData $d): ProviderConnection
    {
        if ($merchant->status !== MerchantStatus::Active) {
            throw new RuleViolation('merchant_suspended', 'This merchant is suspended.', 403);
        }
        if ($mode === Mode::Live && ! config('payhub.live_mode_enabled')) {
            throw new RuleViolation('live_mode_disabled', 'Live payments are not enabled yet.', 403);
        }
        $connection = ProviderConnection::query()
            ->where('public_id', $d->connection)->where('merchant_id', $merchant->id)->where('mode', $mode->value)->first();
        if ($connection === null) {
            throw new RuleViolation('connection_not_found', 'No such connection for this key.', 404);
        }
        if ($connection->status === 'disabled' || ($mode === Mode::Live && $connection->status !== 'verified')) {
            throw new RuleViolation('connection_unavailable', 'This connection cannot take payments.', 422);
        }
        $amount = Money::minor($d->amountMinor, $d->currency);
        if ($connection->provider !== Provider::Paystack && ! $amount->isWholeUnits()) {
            throw ValidationException::withMessages(['amount' => ['M-PESA amounts must be whole shillings.']]);
        }
        if ($amount->minor > (int) config('payhub.max_amount_minor', 15000000)) {
            throw ValidationException::withMessages(['amount' => ['Amount exceeds the maximum allowed.']]);
        }
        if ($d->returnUrl !== null && ! ReturnUrlPolicy::allows($d->returnUrl, $merchant->allowed_return_hosts)) {
            throw ValidationException::withMessages(['return_url' => ['The return URL host is not allowed for this merchant.']]);
        }
        if ($problems = MetadataPolicy::problems($d->metadata)) {
            throw ValidationException::withMessages(['metadata' => $problems]);
        }
        if ($d->payerPhone !== null && PhoneNormalizer::normalize($d->payerPhone) === null) {
            throw ValidationException::withMessages(['payer.phone' => ['Enter a valid Kenyan mobile number.']]);
        }

        return $connection;
    }

    private function insert(Merchant $m, Mode $mode, ProviderConnection $c, CreatePaymentData $d, string $key, string $fingerprint): Payment
    {
        $phone = $d->payerPhone === null ? null : PhoneNormalizer::normalize($d->payerPhone);
        $payment = Payment::create([
            'merchant_id' => $m->id, 'mode' => $mode, 'provider_connection_id' => $c->id,
            'amount_minor' => $d->amountMinor, 'currency' => $d->currency,
            'merchant_reference' => $d->merchantReference, 'description' => $d->description,
            'payer_name' => $d->payerName, 'payer_email' => $d->payerEmail,
            'payer_phone' => $phone,
            'payer_phone_hash' => $phone === null ? null : app(PhoneHasher::class)->hash($phone),
            'idempotency_key' => $key, 'request_fingerprint' => $fingerprint,
            'return_url' => $d->returnUrl, 'metadata' => $d->metadata === [] ? null : $d->metadata,
            'expires_at' => now()->addMinutes((int) config('payhub.payment_ttl_minutes', 30)),
        ])->refresh();
        PaymentEvent::create(['payment_id' => $payment->id, 'type' => 'created', 'actor_type' => ActorType::MerchantApi]);

        return $payment;
    }

    private function find(Merchant $m, Mode $mode, string $key): ?Payment
    {
        return Payment::query()->where('merchant_id', $m->id)->where('mode', $mode->value)->where('idempotency_key', $key)->first();
    }

    private function replay(Payment $existing, string $fingerprint): CreatePaymentResult
    {
        if (! hash_equals((string) $existing->request_fingerprint, $fingerprint)) {
            throw RuleViolation::idempotencyConflict();
        }

        return new CreatePaymentResult($existing, true);
    }
}
