<?php

namespace App\Console\Commands;

use App\Mail\InsightsDigestMail;
use App\Models\FinancialInsight;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendInsightsDigest extends Command
{
    protected $signature = 'insights:digest';

    protected $description = 'Email a weekly summary of newly collected financial insights to opted-in users';

    public function handle(): int
    {
        $insights = FinancialInsight::where('created_at', '>=', now()->subWeek())
            ->orderByDesc('published_at')
            ->get();

        if ($insights->isEmpty()) {
            $this->info('No new insights this week — nothing to send.');

            return self::SUCCESS;
        }

        $recipientCount = 0;

        User::where('insights_digest_enabled', true)
            ->select('id', 'name', 'email')
            ->chunk(100, function ($users) use ($insights, &$recipientCount) {
                foreach ($users as $user) {
                    Mail::to($user->email)->queue(new InsightsDigestMail($insights));
                    $recipientCount++;
                }
            });

        $this->info(sprintf(
            'Queued digest with %d insight(s) for %d recipient(s).',
            $insights->count(),
            $recipientCount
        ));

        return self::SUCCESS;
    }
}
