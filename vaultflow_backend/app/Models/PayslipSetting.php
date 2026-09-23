<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-user configuration for the payslip anomaly detector.
 */
class PayslipSetting extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'target_net_amount',
        'deviation_threshold_percent',
        'shortfall_threshold_percent',
    ];

    protected $casts = [
        'target_net_amount' => 'decimal:2',
        'deviation_threshold_percent' => 'decimal:2',
        'shortfall_threshold_percent' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
