<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Insight\InsightService;
use Illuminate\Console\Command;

/**
 * Polls the official feeds in config/financial_feeds.php, summarizes new
 * items with an LLM, and stores them as read-only suggestions for users to
 * review. Never touches tax_brackets or any other protocol data directly —
 * a human decides whether/how to act on what's collected here.
 */
class FetchFinancialInsights extends Command
{
    protected $signature = 'insights:fetch';

    protected $description = 'Fetch and summarize financial/tax news from official feeds';

    public function handle(InsightService $service): int
    {
        $result = $service->ingestFeeds();

        $this->info(sprintf('Fetched %d feed items.', $result['fetched']));
        $this->info(sprintf('Stored %d new insight(s).', $result['stored']));

        return self::SUCCESS;
    }
}
