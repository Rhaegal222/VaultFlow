<?php

declare(strict_types=1);

namespace App\Http\Requests\Payslips;

use App\Data\Payslips\PayslipData;
use App\Services\Payslips\PdfTextExtractionService;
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
            // Either the original PDF (extracted to text server-side, see
            // PdfTextExtractionService) or already-extracted plain text.
            'authorize_ai_processing' => ['required', 'accepted'],
            'file' => ['required_without:text', 'nullable', 'file', 'mimes:pdf', 'max:10240'],
            'text' => ['required_without:file', 'nullable', 'string', 'min:20', 'max:100000'],
            'source_file_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @throws \RuntimeException if a PDF was uploaded but no text could be extracted from it
     */
    public function toDto(): PayslipData
    {
        $text = $this->file('file')
            ? app(PdfTextExtractionService::class)->extractText($this->file('file'))
            : (string) $this->validated('text');

        return PayslipData::from([
            'text' => $text,
            'source_file_name' => $this->validated('source_file_name') ?? $this->file('file')?->getClientOriginalName(),
        ]);
    }
}
