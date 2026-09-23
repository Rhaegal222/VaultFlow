<?php

declare(strict_types=1);

namespace App\Services\Insight;

use App\Contracts\Insight\InsightInterface;
use App\Mail\InsightsDigestMail;
use App\Models\FinancialInsight;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Business logic for the Insight module: the public financial/tax insights
 * feed (fetch + summarize + store) and its weekly email digest. Eloquent
 * access is delegated entirely to App\Repositories\Insight\InsightRepository
 * (bound to App\Contracts\Insight\InsightInterface); this Service never
 * touches the model directly.
 */
readonly class InsightService
{
    private const MAX_LIST_LIMIT = 50;

    private const DEFAULT_LIST_LIMIT = 20;

    private const DIGEST_CHUNK_SIZE = 100;

    public function __construct(
        private InsightInterface $repository,
        private InsightFeedFetcherService $fetcher,
        private InsightSummarizerService $summarizer,
    ) {}

    /**
     * @return Collection<int, FinancialInsight>
     */
    public function list(?string $category, ?int $limit): Collection
    {
        $limit = min($limit ?? self::DEFAULT_LIST_LIMIT, self::MAX_LIST_LIMIT);

        return $this->repository->list(
            $category !== null ? strtoupper($category) : null,
            $limit
        );
    }

    /**
     * Fetches every configured feed, summarizes and stores any item not
     * already known (deduped by source URL hash). Never touches
     * tax_brackets or other protocol data — this only ever creates
     * read-only suggestions for a human to review.
     *
     * @return array{fetched: int, stored: int}
     */
    public function ingestFeeds(): array
    {
        $items = $this->fetcher->fetchAll();
        $stored = 0;

        foreach ($items as $item) {
            $hash = hash('sha256', $item['source_url']);

            if ($this->repository->existsByUrlHash($hash)) {
                continue;
            }

            $summarized = $this->summarizer->summarize(
                $item['title'],
                $item['raw_content'],
                $item['default_category']
            );

            DB::transaction(fn () => $this->repository->create([
                'source_name' => $item['source_name'],
                'source_url' => $item['source_url'],
                'source_url_hash' => $hash,
                'title' => $item['title'],
                'summary' => $summarized['summary'],
                'category' => $summarized['category'],
                'published_at' => $item['published_at'],
                'fetched_at' => now(),
            ]));

            $stored++;
        }

        return ['fetched' => count($items), 'stored' => $stored];
    }

    /**
     * Emails opted-in users a summary of insights collected in the last
     * week. No-op (and no mail queued) when nothing new was collected.
     *
     * @return array{insightCount: int, recipientCount: int}
     */
    public function sendWeeklyDigest(): array
    {
        $insights = $this->repository->recentlyCreatedSince(now()->subWeek());

        if ($insights->isEmpty()) {
            return ['insightCount' => 0, 'recipientCount' => 0];
        }

        $recipientCount = 0;

        $this->repository->chunkDigestRecipients(
            self::DIGEST_CHUNK_SIZE,
            function (Collection $users) use ($insights, &$recipientCount) {
                foreach ($users as $user) {
                    Mail::to($user->email)->queue(new InsightsDigestMail($insights));
                    $recipientCount++;
                }
            }
        );

        return ['insightCount' => $insights->count(), 'recipientCount' => $recipientCount];
    }
}
