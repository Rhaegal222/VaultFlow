<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Reconciliation\RecoverStatementProcessingRuns;
use Illuminate\Console\Command;

final class RecoverStatementRuns extends Command
{
    protected $signature = 'reconciliation:recover-runs';
    protected $description = 'Recover abandoned statement reconciliation runs without financial posting';

    public function handle(RecoverStatementProcessingRuns $service): int
    {
        $result = $service->recover();
        $this->info(sprintf('Redispatched: %d; exhausted: %d; dispatch failures: %d',
            $result['redispatched'], $result['exhausted'], $result['dispatch_failed']));

        return $result['dispatch_failed'] === 0 ? self::SUCCESS : self::FAILURE;
    }
}
