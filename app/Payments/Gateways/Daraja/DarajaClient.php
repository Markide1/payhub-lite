<?php

declare(strict_types=1);

namespace App\Payments\Gateways\Daraja;

use App\Models\ProviderConnection;
use App\Payments\Exceptions\ProviderUnavailable;
use App\Payments\Exceptions\RuleViolation;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** HTTP only: gets and caches the OAuth token, posts JSON. Returns the status and body whatever they are. */
final class DarajaClient
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $consumerKey,
        private readonly string $consumerSecret,
        private readonly string $cacheKey,
    ) {}

    public static function for(ProviderConnection $connection): self
    {
        $credentials = $connection->credentials ?? [];
        foreach (['consumer_key', 'consumer_secret', 'passkey'] as $field) {
            if (! is_string($credentials[$field] ?? null) || $credentials[$field] === '') {
                throw new RuleViolation('connection_unavailable', "This connection has no Daraja {$field}.", 422);
            }
        }
        if (! $connection->shortcode) {
            throw new RuleViolation('connection_unavailable', 'This connection has no shortcode.', 422);
        }

        return new self(
            (string) config('payhub.daraja.base_url.'.$connection->mode->value),
            $credentials['consumer_key'],
            $credentials['consumer_secret'],
            'daraja:token:'.$connection->id.':'.substr(sha1($credentials['consumer_key']), 0, 8),
        );
    }

    /** Forces a fresh token request. Throws ProviderUnavailable when Daraja does not accept the key and secret. */
    public function checkCredentials(): void
    {
        Cache::forget($this->cacheKey);
        $this->token();
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array{http: int, json: array<string, mixed>}
     */
    public function post(string $path, array $body): array
    {
        $response = $this->send($path, $body);
        if ($response->status() === 401) {   // the cached token expired early: fetch a new one, once
            Cache::forget($this->cacheKey);
            $response = $this->send($path, $body);
        }
        $json = $response->json();

        return ['http' => $response->status(), 'json' => is_array($json) ? $json : []];
    }

    /** @param array<string, mixed> $body */
    private function send(string $path, array $body): Response
    {
        try {
            return Http::baseUrl($this->baseUrl)->withToken($this->token())->acceptJson()->timeout(20)->connectTimeout(5)->post($path, $body);
        } catch (ConnectionException $e) {
            throw new ProviderUnavailable('Could not reach Daraja.', 0, $e);
        }
    }

    private function token(): string
    {
        return Cache::remember($this->cacheKey, 3000, function (): string {
            try {
                $response = Http::baseUrl($this->baseUrl)->withBasicAuth($this->consumerKey, $this->consumerSecret)
                    ->acceptJson()->timeout(15)->connectTimeout(5)->get('/oauth/v1/generate', ['grant_type' => 'client_credentials']);
            } catch (ConnectionException $e) {
                throw new ProviderUnavailable('Could not reach Daraja.', 0, $e);
            }
            $token = $response->json('access_token');
            if (! $response->successful() || ! is_string($token) || $token === '') {
                throw new ProviderUnavailable('Daraja did not issue an access token (HTTP '.$response->status().').');
            }

            return $token;
        });
    }
}
