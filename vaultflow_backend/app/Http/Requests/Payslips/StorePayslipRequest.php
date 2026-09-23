<?php

namespace App\Http\Requests\Payslips;

use Illuminate\Foundation\Http\FormRequest;

class StorePayslipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Plain text already extracted from the payslip PDF (no
            // PDF-to-text dependency is available in the backend yet —
            // see the payslips feature's open questions).
            'text' => ['required', 'string', 'min:20'],
            'source_file_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
