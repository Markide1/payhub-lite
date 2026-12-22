<?php

declare(strict_types=1);

namespace App\Payments\Gateways\Paystack;

use App\Models\ProviderConnection;
use App\Payments\Exceptions\ProviderUnavailable;
use App\Payments\Exceptions\RuleViolation;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Thin HTTP wrapper. Knows how to call Paystack and nothing about payments. */
final class PaystackClient
{
    public function __construct(private readonly string $secretKey, private readonly string $baseUrl) {}

    public static function for(ProviderConnection $connection): self
    {
        $key = $connection->credentials['secret_key'] ?? null;
        if (! is_string($key) || $key === '') {
            throw new RuleViolation('connection_unavailable', 'This connection has no Paystack secret key.', 422);
        }

        return new self($key, (string) config('payhub.paystack.base_url'));
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{http: int, json: array<string, mixed>}
     */
    public function post(string $path, array $body): array
    {
        return $this->send(fn (PendingRequest $r) => $r->post($path, $body));
    }

    /** @return array{http: int, json: array<string, mixed>} */
    public function get(string $path): array
    {
        // No retries here. Reads are repeated by the queue and the scheduler; a repeated write could be a second charge.
        return $this->send(fn (PendingRequest $r) => $r->get($path));
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     * @return array{http: int, json: array<string, mixed>}
     */
    private function send(callable $call): array
    {
        $request = Http::baseUrl($this->baseUrl)->withToken($this->secretKey)->acceptJson()->timeout(15)->connectTimeout(5);
        try {
            $response = $call($request);
        } catch (ConnectionException $e) {
            throw new ProviderUnavailable('Could not reach Paystack.', 0, $e);
        }
        if ($response->serverError()) {
            throw new ProviderUnavailable('Paystack returned HTTP '.$response->status().'.');
        }
        $json = $response->json();

        return ['http' => $response->status(), 'json' => is_array($json) ? $json : []];
    }
}
