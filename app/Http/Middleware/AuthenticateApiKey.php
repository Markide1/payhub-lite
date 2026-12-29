<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Api\ApiResponder;
use App\Models\ApiKey;
use App\Payments\Enums\MerchantStatus;
use App\Payments\Services\ApiKeyGenerator;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Usage: AuthenticateApiKey::class.':payments:write'. The key decides merchant and mode. */
final class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next, string $scope = 'payments:read'): Response
    {
        $token = (string) $request->bearerToken();
        $parsed = ApiKeyGenerator::parse($token);
        $key = $parsed === null ? null : ApiKey::query()
            ->with('merchant')
            ->where('prefix', $parsed['prefix'])
            ->where('key_hash', ApiKeyGenerator::hash($token))
            ->first();

        if ($key === null || ! $key->isActive()) {
            return ApiResponder::error('unauthenticated', 'Missing, invalid or revoked API key.', 401, [], ['WWW-Authenticate' => 'Bearer']);
        }
        if ($key->merchant->status !== MerchantStatus::Active) {
            return ApiResponder::error('forbidden', 'This merchant is suspended.', 403);
        }
        if ($key->scopes !== null && ! in_array($scope, $key->scopes, true)) {
            return ApiResponder::error('forbidden', "This key lacks the {$scope} scope.", 403);
        }
        if ($key->last_used_at === null || $key->last_used_at->lt(now()->subMinutes(5))) {
            $key->forceFill(['last_used_at' => now()])->saveQuietly();
        }
        $request->attributes->set('api_key', $key);

        return $next($request);
    }
}
