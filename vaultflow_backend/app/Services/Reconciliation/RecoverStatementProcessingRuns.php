<?php

declare(strict_types=1);

namespace App\Services\Reconciliation;

use App\Jobs\ProcessStatementReconciliation;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Bounded operational recovery; never confirms reconciliation or posts movements. */
final class RecoverStatementProcessingRuns
{
    private const LIMIT = 100;
    private const COOLDOWN_SECONDS = 120;

    public function recover(): array
    {
        $claims = DB::transaction(function (): array {
            $now = now();
            $rows = DB::table('statement_processing_runs')
                ->where(fn ($q) => $q->whereNull('recovery_not_before')->orWhere('recovery_not_before', '<=', $now))
                ->where(function ($q) use ($now) {
                    $q->where(fn ($queued) => $queued->where('status', 'queued')
                        ->where('created_at', '<=', $now->copy()->subSeconds(self::COOLDOWN_SECONDS)))
                        ->orWhere(fn ($running) => $running->where('status', 'running')->where('lease_until', '<=', $now));
                })
                ->orderBy('created_at')->orderBy('id')->limit(self::LIMIT)
                ->lock('for update skip locked')->get(['id', 'attempts']);
            $redispatch = [];
            $exhausted = 0;
            foreach ($rows as $row) {
                $query = DB::table('statement_processing_runs')->where('id', $row->id);
                if ((int) $row->attempts >= StatementProcessingRuns::MAX_ATTEMPTS) {
                    $query->update(['status' => 'failed', 'attempt_token' => null, 'lease_until' => null,
                        'finished_at' => $now, 'outcome_code' => 'attempt_limit']);
                    $exhausted++;
                    continue;
                }
                $query->update(['status' => 'queued', 'attempt_token' => null, 'lease_until' => null,
                    'outcome_code' => 'recovery_queued', 'finished_at' => null,
                    'recovery_not_before' => $now->copy()->addSeconds(self::COOLDOWN_SECONDS)]);
                $redispatch[] = $row->id;
            }
            return ['ids' => $redispatch, 'exhausted' => $exhausted];
        }, 3);
        $sent = $failed = 0;
        foreach ($claims['ids'] as $id) {
            try {
                ProcessStatementReconciliation::dispatch($id)->afterCommit();
                $sent++;
            } catch (Throwable) {
                // The durable queued state is retained; no private exception payload.
                $failed++;
            }
        }

        return ['redispatched' => $sent, 'exhausted' => $claims['exhausted'], 'dispatch_failed' => $failed];
    }
}
