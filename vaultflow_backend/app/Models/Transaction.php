<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        'user_id',
        'date',
        'value_date',
        'amount',
        'currency',
        'type',
        'description',
        'category_id',
        'from_asset_id',
        'to_asset_id',
        'is_reconciled',
        'is_internal_transfer',
        'matched_transfer_id',
        'import_source',
        'import_ref',
        'notes',
    ];

    protected $casts = [
        'date' => 'date',
        'value_date' => 'date',
        'amount' => 'decimal:2',
        'is_reconciled' => 'boolean',
        'is_internal_transfer' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fromAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'from_asset_id');
    }

    public function toAsset(): BelongsTo
    {
        return $this->belongsTo(Asset::class, 'to_asset_id');
    }

    /**
     * The other leg of this internal transfer, once matched by
     * TransactionTransferMatchingService (e.g. the inflow on Account B paired with
     * this outflow on Account A).
     */
    public function matchedTransfer(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'matched_transfer_id');
    }
}
