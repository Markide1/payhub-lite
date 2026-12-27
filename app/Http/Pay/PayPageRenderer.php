<?php

declare(strict_types=1);

namespace App\Http\Pay;

use App\Models\Payment;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Enums\Provider;
use Illuminate\Http\Response;

/** Builds the hosted pay page and its safe headers. Shared by every pay controller. */
final class PayPageRenderer
{
    public function find(string $publicId): Payment
    {
        return Payment::query()->with(['merchant', 'connection'])->where('public_id', $publicId)->firstOrFail();
    }

    public function render(Payment $payment, ?string $error = null, bool $confirming = false, int $status = 200): Response
    {
        return response()->view('pay.show', [
            'payment' => $payment, 'method' => $this->method($payment), 'error' => $error, 'confirming' => $confirming,
            'tillNumber' => $payment->connection->till_number,
        ], $status)->withHeaders($this->headers());
    }

    /** @return array<string, string> */
    public function headers(): array
    {
        return [
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            // https: in form-action because some browsers apply it to the redirect to the provider's checkout.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; form-action 'self' https:; frame-ancestors 'none'; base-uri 'none'",
        ];
    }

    /** Which way this payment can be paid right now, or null when it cannot. */
    private function method(Payment $payment): ?string
    {
        /** @var S $status */
        $status = $payment->status;
        if (! in_array($status, [S::Created, S::Failed, S::Pending], true) || $payment->expires_at->isPast()) {
            return null;
        }

        return match ($payment->connection->provider) {
            Provider::Paystack => 'paystack',
            Provider::DarajaStk => 'stk',
            Provider::TillManual => $status === S::Created ? 'till' : null,
        };
    }
}
