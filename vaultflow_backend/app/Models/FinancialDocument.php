<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialDocument extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id', 'content_hash', 'size_bytes', 'mime_type', 'source',
        'encrypted_content',
    ];

    protected $hidden = ['encrypted_content'];

    protected $casts = [
        'encrypted_content' => 'encrypted',
        'period_start' => 'date',
        'period_end' => 'date',
        'size_bytes' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
