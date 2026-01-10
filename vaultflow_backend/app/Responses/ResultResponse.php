<?php

namespace App\Responses;

use Illuminate\Http\JsonResponse;

class ResultResponse extends JsonResponse
{
    public function __construct(mixed $data = null, string $message = 'Success', int $status = 200)
    {
        parent::__construct([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $status);
    }
}
