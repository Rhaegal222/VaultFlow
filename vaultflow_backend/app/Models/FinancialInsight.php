<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A financial/tax news item collected from official feeds (see
 * config/financial_feeds.php) and summarized by an LLM via
 * App\Services\Insights\InsightSummarizerService.
 *
 * Public, read-only for the frontend: nothing here ever auto-updates
 * protocol data like tax_brackets — a human reviews and applies changes
 * manually if warranted.
 */
class FinancialInsight extends Model
{
    protected $fillable = [
        'source_name',
        'source_url',
        'source_url_hash',
        'title',
        'summary',
        'category',
        'published_at',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'fetched_at' => 'datetime',
        ];
    }
}
