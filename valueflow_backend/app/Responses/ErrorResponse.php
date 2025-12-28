<?php

namespace App\Responses;

use Illuminate\Http\JsonResponse;

class ErrorResponse extends JsonResponse
{
    public function __construct(string $message = 'Error', int $status = 400, mixed $errors = null)
    {
        parent::__construct([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $status);
    }
}
