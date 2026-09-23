<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Public tax-bracket reference data (e.g. Italian IRPEF brackets).
 * Contains no user data — served to every client regardless of account,
 * and used by the frontend to enrich its own bundled defaults
 * (see vaultflow_frontend/src/features/tax/domain/types.ts).
 */
class TaxBracket extends Model
{
    protected $fillable = [
        'country',
        'year',
        'min_income',
        'max_income',
        'rate',
        'base_tax',
        'bracket_order',
    ];

    protected function casts(): array
    {
        return [
            'min_income' => 'integer',
            'max_income' => 'integer',
            'rate' => 'float',
            'base_tax' => 'integer',
            'bracket_order' => 'integer',
        ];
    }
}
