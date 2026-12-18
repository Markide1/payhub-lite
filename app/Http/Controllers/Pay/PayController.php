<?php

declare(strict_types=1);

namespace App\Http\Controllers\Pay;

use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

final class PayController
{
    public function show(string $publicId): Response
    {
        $payment = Payment::query()->with(['merchant', 'connection'])->where('public_id', $publicId)->firstOrFail();

        return response()->view('pay.show', ['payment' => $payment])->withHeaders($this->headers());
    }

    public function status(string $publicId): JsonResponse
    {
        $payment = Payment::query()->where('public_id', $publicId)->firstOrFail();

        return response()->json(['status' => $payment->status->value])->withHeaders($this->headers());
    }

    /** @return array<string, string> */
    private function headers(): array
    {
        return [
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'",
        ];
    }
}
