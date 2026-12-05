<?php

declare(strict_types=1);

namespace App\Responses;

use Illuminate\Auth\AuthenticationException;
use Throwable;

/** Never copy exception messages, numeric codes, request data or traces to auth responses. */
final class AuthFailureResponse
{
    public static function fromThrowable(Throwable $error, string $denialMessage = 'auth.token_invalid'): ErrorResponse
    {
        if ($error instanceof AuthenticationException) {
            return new ErrorResponse(__($denialMessage), 401, ['code' => 'AUTH_DENIED']);
        }

        return self::unavailable();
    }

    public static function unavailable(): ErrorResponse
    {
        return new ErrorResponse(__('auth.service_unavailable'), 500, ['code' => 'AUTH_UNAVAILABLE']);
    }
}
