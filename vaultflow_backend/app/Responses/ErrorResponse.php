<?php

namespace App\Responses;

use Illuminate\Http\JsonResponse;
use Throwable;

class ErrorResponse extends JsonResponse
{
    public function __construct(string|Throwable $message = 'Error', int $status = 400, mixed $errors = null)
    {
        if ($message instanceof Throwable) {
            $errors = $errors ?? ($message->getCode() ?: null);
            $status = $this->resolveStatus($message, $status);
            $message = $message->getMessage();
        }

        parent::__construct([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }

    protected function resolveStatus(Throwable $e, int $default): int
    {
        if ($e instanceof \Illuminate\Auth\AuthenticationException) {
            return 401;
        }

        if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
            return $e->getStatusCode();
        }

        return $default;
    }
}
