<?php

namespace App\Console\Commands;

use App\Models\FinancialInsight;
use App\Services\Insights\FeedFetcherService;
use App\Services\Insights\InsightSummarizerService;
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

    public function handle(FeedFetcherService $fetcher, InsightSummarizerService $summarizer): int
    {
        $items = $fetcher->fetchAll();
        $this->info(sprintf('Fetched %d feed items.', count($items)));

        $created = 0;

        foreach ($items as $item) {
            $hash = hash('sha256', $item['source_url']);

            if (FinancialInsight::where('source_url_hash', $hash)->exists()) {
                continue;
            }

            $result = $summarizer->summarize(
                $item['title'],
                $item['raw_content'],
                $item['default_category']
            );

            FinancialInsight::create([
                'source_name' => $item['source_name'],
                'source_url' => $item['source_url'],
                'source_url_hash' => $hash,
                'title' => $item['title'],
                'summary' => $result['summary'],
                'category' => $result['category'],
                'published_at' => $item['published_at'],
                'fetched_at' => now(),
            ]);

            $created++;
        }

        $this->info(sprintf('Stored %d new insight(s).', $created));

        return self::SUCCESS;
    }
}
