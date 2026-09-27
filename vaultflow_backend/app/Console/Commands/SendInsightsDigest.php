<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Insight\InsightService;
use Illuminate\Console\Command;

/**
 * Emails a weekly summary of newly collected financial insights to
 * opted-in users. See App\Services\Insight\InsightService::sendWeeklyDigest()
 * for eligibility and mailing logic.
 */
class SendInsightsDigest extends Command
{
    protected $signature = 'insights:digest';

    protected $description = 'Email a weekly summary of newly collected financial insights to opted-in users';

    public function handle(InsightService $service): int
    {
        $result = $service->sendWeeklyDigest();

        if ($result['insightCount'] === 0) {
            $this->info('No new insights this week — nothing to send.');

            return self::SUCCESS;
        }

        $this->info(sprintf(
            'Queued digest with %d insight(s) for %d recipient(s).',
            $result['insightCount'],
            $result['recipientCount']
        ));

        return self::SUCCESS;
    }
}
