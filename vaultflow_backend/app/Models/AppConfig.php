<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'platform',
        'current_version',
        'min_version',
        'force_update',
        'store_url',
        'message_it',
    ];

    protected $casts = [
        'force_update' => 'boolean',
    ];
}
