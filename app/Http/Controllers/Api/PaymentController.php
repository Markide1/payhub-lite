<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Api\ApiResponder;
use App\Http\Api\PaymentPresenter;
use App\Http\Requests\CreatePaymentRequest;
use App\Models\ApiKey;
use App\Models\Payment;
use App\Payments\Actions\CancelPayment;
use App\Payments\Actions\CreatePayment;
use App\Payments\Data\CreatePaymentData;
use App\Payments\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PaymentController
{
    public function store(CreatePaymentRequest $request, CreatePayment $action): JsonResponse
    {
        $idem = $request->header('Idempotency-Key');
        if (! is_string($idem) || ! preg_match('/^[A-Za-z0-9._:-]{16,100}$/', $idem)) {
            return ApiResponder::error('validation_failed', 'The request is invalid.', 422, [
                'Idempotency-Key' => ['Required, 16 to 100 characters of letters, digits, dot, dash, underscore or colon.'],
            ]);
        }
        $key = $this->key($request);

        return ApiResponder::guard(function () use ($request, $action, $key, $idem): JsonResponse {
            $result = $action->handle($key->merchant, $key->mode, CreatePaymentData::fromArray($request->validated()), $idem);

            return response()->json(
                ['data' => PaymentPresenter::toArray($result->payment)],
                $result->replayed ? 200 : 201,
                $result->replayed ? ['Idempotent-Replay' => 'true'] : [],
            );
        });
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return ApiResponder::guard(fn () => response()->json(['data' => PaymentPresenter::toArray($this->owned($request, $id))]));
    }

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $parsed = is_string($status) ? PaymentStatus::tryFrom(strtoupper($status)) : null;
        if (is_string($status) && $parsed === null) {
            return ApiResponder::error('validation_failed', 'The request is invalid.', 422, ['status' => ['Unknown status.']]);
        }
        $reference = $request->query('merchant_reference');
        $page = $this->scoped($request)
            ->when($parsed, fn ($q) => $q->where('status', $parsed?->value))
            ->when(is_string($reference), fn ($q) => $q->where('merchant_reference', $reference))
            ->orderByDesc('id')->with('connection')->cursorPaginate(25);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Payment $p) => PaymentPresenter::toArray($p))->all(),
            'next_cursor' => $page->nextCursor()?->encode(),
        ]);
    }

    public function cancel(Request $request, string $id, CancelPayment $action): JsonResponse
    {
        return ApiResponder::guard(fn () => response()->json(
            ['data' => PaymentPresenter::toArray($action->handle($this->owned($request, $id)))],
        ));
    }

    /**
     * Every query is scoped to the key's merchant and mode. This is the tenant isolation boundary.
     *
     * @return Builder<Payment>
     */
    private function scoped(Request $request): Builder
    {
        $key = $this->key($request);

        return Payment::query()->where('merchant_id', $key->merchant_id)->where('mode', $key->mode->value);
    }

    private function owned(Request $request, string $publicId): Payment
    {
        return $this->scoped($request)->where('public_id', $publicId)->firstOrFail();
    }

    private function key(Request $request): ApiKey
    {
        $key = $request->attributes->get('api_key');
        assert($key instanceof ApiKey);

        return $key;
    }
}
