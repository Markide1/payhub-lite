<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Api\ApiResponder;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

final class CreatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // access is decided by AuthenticateApiKey
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:100'],
            'currency' => ['required', 'in:KES'],
            'connection' => ['required', 'string', 'size:30'],
            'merchant_reference' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9._:-]+$/'],
            'description' => ['nullable', 'string', 'max:190'],
            'payer' => ['nullable', 'array'],
            'payer.name' => ['nullable', 'string', 'max:120'],
            'payer.email' => ['nullable', 'email', 'max:190'],
            'payer.phone' => ['nullable', 'string', 'max:20'],
            'return_url' => ['nullable', 'string', 'max:500'],
            'metadata' => ['nullable', 'array'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            ApiResponder::error('validation_failed', 'The request is invalid.', 422, $validator->errors()->toArray()),
        );
    }
}
