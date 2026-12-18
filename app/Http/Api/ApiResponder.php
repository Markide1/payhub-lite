<?php

declare(strict_types=1);

namespace App\Http\Api;

use App\Payments\Exceptions\InvalidTransition;
use App\Payments\Exceptions\RuleViolation;
use Closure;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/** One error shape for the whole API: {"error": {"code", "message", "fields"?}}. */
final class ApiResponder
{
    /**
     * @param  array<string, list<string>>  $fields
     * @param  array<string, string>  $headers
     */
    public static function error(string $code, string $message, int $status, array $fields = [], array $headers = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message] + ($fields === [] ? [] : ['fields' => $fields]);

        return response()->json(['error' => $error], $status, $headers);
    }

    /** Run a controller body and turn expected domain failures into API errors. */
    public static function guard(Closure $body): JsonResponse
    {
        try {
            return $body();
        } catch (ValidationException $e) {
            return self::error('validation_failed', 'The request is invalid.', 422, $e->errors());
        } catch (RuleViolation $e) {
            return self::error($e->errorCode, $e->getMessage(), $e->httpStatus, $e->fields);
        } catch (InvalidTransition) {
            return self::error('invalid_state', 'The payment cannot move to that state.', 409);
        } catch (ModelNotFoundException) {
            return self::error('not_found', 'Not found.', 404);
        }
    }
}
