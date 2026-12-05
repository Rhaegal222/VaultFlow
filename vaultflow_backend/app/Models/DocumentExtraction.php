<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class DocumentExtraction extends Model
{
    use HasUuids;
    public $timestamps = false;
    protected $fillable = ['financial_document_id', 'revision', 'parser_id', 'parser_version', 'payload', 'created_at'];
    protected $hidden = ['payload'];
    protected $casts = ['payload' => 'encrypted:array', 'revision' => 'integer', 'created_at' => 'datetime'];
}
