<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asset extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'name',
        'type',
        'tracking_enabled',
        'balance',
        'interest_config',
        'crypto_config',
    ];

    protected $casts = [
        'tracking_enabled' => 'boolean',
        'balance' => 'decimal:2',
        'interest_config' => 'array',
        'crypto_config' => 'array',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
