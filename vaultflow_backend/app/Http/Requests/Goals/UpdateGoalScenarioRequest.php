<?php

declare(strict_types=1);

namespace App\Http\Requests\Goals;

use App\Data\Goals\GoalScenarioData;
use App\Services\GoalProjectionService;
use Illuminate\Foundation\Http\FormRequest;

class UpdateGoalScenarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'monthly_income' => ['numeric'],
            'monthly_fixed_expenses' => ['numeric'],
            'one_time_costs' => ['nullable', 'array', 'list', 'max:'.GoalProjectionService::MAX_ONE_TIME_COSTS],
            'one_time_costs.*' => ['array:month_offset,amount,label'],
            'one_time_costs.*.month_offset' => ['required_with:one_time_costs', 'integer', 'min:0', 'max:'.GoalProjectionService::MAX_HORIZON_MONTHS],
            'one_time_costs.*.amount' => ['required_with:one_time_costs', 'numeric'],
            'one_time_costs.*.label' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function toDto(): GoalScenarioData
    {
        return GoalScenarioData::from($this->validated());
    }
}
