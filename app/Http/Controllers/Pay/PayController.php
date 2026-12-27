<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pay;

use App\Http\Pay\PayPageRenderer;
use App\Payments\Actions\StartCheckout;
use App\Payments\Exceptions\RuleViolation;
use App\Payments\Jobs\ReconcilePayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class PayController
{
    public function __construct(private readonly PayPageRenderer $page) {}

    public function show(string $publicId): Response
    {
        return $this->page->render($this->page->find($publicId));
    }

    public function status(string $publicId): JsonResponse
    {
        return response()->json(['status' => $this->page->find($publicId)->status->value])->withHeaders($this->page->headers());
    }

    /** Where the payer lands after Paystack or after an M-PESA prompt. The query string is ignored: the provider is asked instead. */
    public function returned(string $publicId): Response
    {
        $payment = $this->page->find($publicId);
        if (! $payment->status->isFinal()) {
            // The page refreshes every few seconds. Ask the provider at most once per eight seconds.
            RateLimiter::attempt('reconcile-payment:'.$payment->id, 1, fn () => ReconcilePayment::dispatch($payment->id), 8);
            $payment->refresh();
        }

        return $this->page->render($payment, null, ! $payment->status->isFinal());
    }

    public function checkout(Request $request, string $publicId, StartCheckout $start): Response|RedirectResponse
    {
        $payment = $this->page->find($publicId);
        $input = Validator::make($request->all(), ['email' => ['nullable', 'email', 'max:190']]);
        if ($input->fails()) {
            return $this->page->render($payment, $input->errors()->first(), status: 422);
        }
        try {
            $attempt = $start->handle($payment, $request->string('email')->toString() ?: null);
        } catch (ValidationException $e) {
            return $this->page->render($payment, collect($e->errors())->flatten()->first(), status: 422);
        } catch (RuleViolation $e) {
            return $this->page->render($payment, $e->getMessage(), status: $e->httpStatus);
        }
        $url = $attempt->raw_response['authorization_url'] ?? null;
        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            return $this->page->render($payment, 'The payment provider did not return a checkout page. Please try again.', status: 502);
        }

        return redirect()->away($url, 303);
    }
}
