<?php

declare(strict_types=1);

namespace App\Services\Insight;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fetches and parses RSS/Atom feeds listed in config/financial_feeds.php.
 * Never throws on a bad/unreachable feed — logs and returns an empty list
 * so one broken government feed doesn't stop the others from being fetched.
 */
class InsightFeedFetcherService
{
    /**
     * @return array<int, array{source_name: string, source_url: string, title: string, raw_content: string, published_at: ?string, default_category: string}>
     */
    public function fetchAll(): array
    {
        $items = [];

        foreach (config('financial_feeds', []) as $feed) {
            $items = array_merge($items, $this->fetchFeed($feed));
        }

        return $items;
    }

    private function fetchFeed(array $feed): array
    {
        try {
            $response = Http::timeout(15)->get($feed['url']);

            if (! $response->successful()) {
                Log::warning("financial-insights: feed unreachable [{$feed['name']}] status={$response->status()}");

                return [];
            }

            $xml = @simplexml_load_string($response->body());

            if ($xml === false) {
                Log::warning("financial-insights: could not parse XML for [{$feed['name']}]");

                return [];
            }

            $entries = $xml->channel->item ?? $xml->entry ?? [];
            $items = [];

            foreach ($entries as $entry) {
                $link = (string) ($entry->link ?? '');
                $title = trim((string) ($entry->title ?? ''));

                if (! $link || ! $title) {
                    continue;
                }

                $description = trim((string) ($entry->description ?? $entry->summary ?? ''));
                $pubDate = (string) ($entry->pubDate ?? $entry->published ?? '');

                $items[] = [
                    'source_name' => $feed['name'],
                    'source_url' => $link,
                    'title' => $title,
                    'raw_content' => strip_tags($description),
                    'published_at' => $pubDate ? date('Y-m-d H:i:s', strtotime($pubDate)) : null,
                    'default_category' => $feed['default_category'] ?? 'ALTRO',
                ];
            }

            return $items;
        } catch (\Throwable $e) {
            Log::warning("financial-insights: exception fetching [{$feed['name']}]: {$e->getMessage()}");

            return [];
        }
    }
}
