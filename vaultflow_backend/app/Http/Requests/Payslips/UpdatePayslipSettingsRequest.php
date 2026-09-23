<?php

namespace App\Http\Requests\Payslips;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePayslipSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'target_net_amount' => ['nullable', 'numeric', 'min:0'],
            'deviation_threshold_percent' => ['nullable', 'numeric', 'min:1', 'max:100'],
            'shortfall_threshold_percent' => ['nullable', 'numeric', 'min:1', 'max:100'],
        ];
    }
}
