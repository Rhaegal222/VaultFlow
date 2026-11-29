<?php
declare(strict_types=1);

namespace App\Http\Requests\Payslips;

use Illuminate\Foundation\Http\FormRequest;

class StorePayslipRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            // Legacy consent flag accepted for compatibility; no external AI is called.
            'authorize_ai_processing' => ['sometimes', 'boolean'],
            'file' => ['required_without:text', 'prohibits:text', 'nullable', 'file', 'mimes:pdf', 'max:5120'],
            'text' => ['required_without:file', 'prohibits:file', 'nullable', 'string', 'min:20', 'max:100000'],
            'source_file_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
