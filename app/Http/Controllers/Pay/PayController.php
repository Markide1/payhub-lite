<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pay;

use App\Models\Payment;
use App\Payments\Actions\StartCheckout;
use App\Payments\Enums\PaymentStatus as S;
use App\Payments\Enums\Provider;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Jobs\ReconcilePayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class PayController
{
    public function show(string $publicId): Response
    {
        return $this->page($this->find($publicId));
    }

    public function status(string $publicId): JsonResponse
    {
        return response()->json(['status' => $this->find($publicId)->status->value])->withHeaders($this->headers());
    }

    /** Where Paystack sends the payer back. The query string is ignored: the provider is asked instead. */
    public function returned(string $publicId): Response
    {
        $payment = $this->find($publicId);
        if (! $payment->status->isFinal()) {
            ReconcilePayment::dispatch($payment->id);
            $payment->refresh();
        }

        return $this->page($payment, confirming: ! $payment->status->isFinal());
    }

    public function checkout(Request $request, string $publicId, StartCheckout $start): Response|RedirectResponse
    {
        $payment = $this->find($publicId);
        $input = Validator::make($request->all(), ['email' => ['nullable', 'email', 'max:190']]);
        if ($input->fails()) {
            return $this->page($payment, $input->errors()->first(), status: 422);
        }
        try {
            $attempt = $start->handle($payment, $request->string('email')->toString() ?: null);
        } catch (ValidationException $e) {
            return $this->page($payment, collect($e->errors())->flatten()->first(), status: 422);
        } catch (RuleViolation $e) {
            return $this->page($payment, $e->getMessage(), status: $e->httpStatus);
        }
        $url = $attempt->raw_response['authorization_url'] ?? null;
        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            return $this->page($payment, 'The payment provider did not return a checkout page. Please try again.', status: 502);
        }

        return redirect()->away($url, 303);
    }

    private function find(string $publicId): Payment
    {
        return Payment::query()->with(['merchant', 'connection'])->where('public_id', $publicId)->firstOrFail();
    }

    private function page(Payment $payment, ?string $error = null, bool $confirming = false, int $status = 200): Response
    {
        $canPay = $payment->connection->provider === Provider::Paystack
            && in_array($payment->status, [S::Created, S::Failed, S::Pending], true)
            && $payment->expires_at->isFuture();

        return response()->view('pay.show', [
            'payment' => $payment, 'canPay' => $canPay, 'error' => $error, 'confirming' => $confirming,
        ], $status)->withHeaders($this->headers());
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return [
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            // https: in form-action because some browsers apply it to the redirect to the provider's checkout.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; form-action 'self' https:; frame-ancestors 'none'; base-uri 'none'",
        ];
    }
}
