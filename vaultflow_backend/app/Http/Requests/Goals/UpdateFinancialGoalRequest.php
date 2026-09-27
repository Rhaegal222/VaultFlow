<?php

declare(strict_types=1);

namespace App\Http\Requests\Goals;

use App\Data\Goals\FinancialGoalData;
use Illuminate\Foundation\Http\FormRequest;

class UpdateFinancialGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'target_amount' => ['required', 'numeric'],
            'target_date' => ['nullable', 'date'],
            'starting_balance' => ['nullable', 'numeric'],
        ];
    }

    public function toDto(): FinancialGoalData
    {
        return FinancialGoalData::from($this->validated());
    }
}
