<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCarExpenseRequest;
use App\Responses\ResultResponse;
use App\Services\CarExpenseService;

class CarExpenseController extends Controller
{
    /**
     * @OA\Post(
     *     path="/api/v1/car-expenses",
     *     @OA\Response(response="200", description="Store car expense")
     * )
     */
    public function store(StoreCarExpenseRequest $request, CarExpenseService $service)
    {
        // $this->authorize('create', CarExpense::class); // Policy filtering later
        $result = $service->createExpense($request->user(), $request->toDto());
        return new ResultResponse($result);
    }
}
