<?php

namespace App\Exceptions;

use Exception;
use Symfony\Component\HttpKernel\Exception\HttpException;

class InsufficientBudgetException extends HttpException
{
    public function __construct(string $message = null)
    {
        parent::__construct(400, $message ?? __('messages.car_expense.budget_exceeded'));
    }
}
