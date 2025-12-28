<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\CarExpenseController;

Route::post('/car-expenses', [CarExpenseController::class, 'store']);
