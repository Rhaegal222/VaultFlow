<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A single monthly payslip (busta paga), either manually entered or
 * extracted from an uploaded PDF's text via an AIProviderInterface
 * implementation (see App\Services\Payslips\PayslipExtractionService).
 */
class Payslip extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'financial_document_id',
        'document_extraction_id',
        'payment_kind',
        'month',
        'employer',
        'gross_amount',
        'net_amount',
        'worked_hours',
        'inps_contribution',
        'irpef_withholding',
        'raw_extracted_json',
        'source_file_name',
    ];

    protected $casts = [
        'month' => 'date',
        'gross_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
        'worked_hours' => 'decimal:2',
        'inps_contribution' => 'decimal:2',
        'irpef_withholding' => 'decimal:2',
        'raw_extracted_json' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
