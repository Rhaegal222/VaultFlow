<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Reconciliation\StatementProcessingRuns;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

final class ProcessStatementReconciliation implements ShouldQueue, ShouldBeEncrypted
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    public int $timeout = 60;

    public array $backoff = [15, 45, 75];

    public function __construct(public readonly string $runId) {}

    public function handle(StatementProcessingRuns $runs): void
    {
        if (! $runs->execute($this->runId) && $this->job !== null) {
            $this->release(15);
        }
    }
}
