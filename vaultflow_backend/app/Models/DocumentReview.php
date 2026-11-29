<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class DocumentReview extends Model
{
    use HasUuids;
    public $timestamps = false;
    protected $fillable = ['document_extraction_id', 'decision', 'corrections', 'created_at'];
    protected $hidden = ['corrections'];
    protected $casts = ['corrections' => 'encrypted:array', 'created_at' => 'datetime'];
}
