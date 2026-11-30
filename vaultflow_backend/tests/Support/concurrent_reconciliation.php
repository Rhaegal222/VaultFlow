<?php

declare(strict_types=1);

// Test-only worker. Never use an application database.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'vaultflow_test'
    || config('database.connections.pgsql.url')) {
    exit(2);
}
try {
    $owner = \App\Models\User::findOrFail((int) $argv[1]);
    $lock = (int) $argv[2];
    $command = $argv[3];
    $args = json_decode($argv[4], true, 512, JSON_THROW_ON_ERROR);
    $pid = \Illuminate\Support\Facades\DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
    $commitGate = isset($argv[5]) ? (int) $argv[5] : null;
    fwrite(STDOUT, "READY PID=".$pid."\n");
    fflush(STDOUT);
    \Illuminate\Support\Facades\DB::select('SELECT pg_advisory_lock_shared(?)', [$lock]);
    try {
        if ($commitGate !== null) {
            \Illuminate\Support\Facades\DB::beginTransaction();
        }
        $selectionCalls = 0;
        $result = match ($command) {
            'public_fx_receipt' => (new \App\Services\Reconciliation\PublicFxComparisonReceipt())->recordFromSelection(
                $owner, $args[0], $args[1], 'CHF', 'CAD', $args[2], $args[2],
                new \DateTimeImmutable($args[3]), new \DateTimeImmutable($args[3]), 0,
                $args[4], $args[5], $args[6], $args[7], static function () use (&$selectionCalls, $args): array {
                    $selectionCalls++;
                    return $args[8];
                }),
            'revision_review' => (new \App\Services\Reconciliation\StatementRevisionReview())->record($owner, ...$args),
            'revision_reprocess' => \Illuminate\Support\Facades\DB::transaction(function () use ($owner, $args) {
                [$documentId, $assetId, $expected] = $args;
                $document = \App\Models\FinancialDocument::query()->where('user_id', $owner->id)
                    ->whereKey($documentId)->lockForUpdate()->firstOrFail();
                if ((int) $document->revision !== $expected || $document->status !== 'validated') {
                    throw \Illuminate\Validation\ValidationException::withMessages(['revision' => 'Synthetic revision changed.']);
                }
                // Synthetic transition, followed by real P1/P2 services.
                \Illuminate\Support\Facades\DB::table('financial_documents')->where('id', $documentId)->update(['status' => 'pending']);
                app(\App\Services\Documents\DocumentProcessingService::class)->process($owner, $documentId);
                app(\App\Services\Documents\DocumentReviewService::class)->decide($owner, $documentId, $expected + 1, 'confirm');
                $receipt = app(\App\Services\Reconciliation\StatementImportApplication::class)->import($owner, $documentId, $expected + 1, $assetId);
                return ['id' => $receipt->id];
            }, 3),
            'transfer' => (new \App\Services\Reconciliation\StagedTransferReconciliation())->confirmExact($owner, ...$args),
            'reviewed_transfer' => (new \App\Services\Reconciliation\StagedTransferReconciliation())->confirmReviewedExact($owner, ...$args),
            'reject_transfer' => (new \App\Services\Reconciliation\StagedTransferReconciliation())->rejectCandidate($owner, ...$args),
            'reverse' => (new \App\Services\Reconciliation\StagedTransferReconciliation())->reverse($owner, ...$args),
            'salary' => (new \App\Services\Reconciliation\SalaryReceiptAllocation())->allocate($owner, ...$args),
            'observation' => (new \App\Services\Reconciliation\ObservationRegistry())->record($owner, ...$args),
            'legacy_import' => app(\App\Services\TransactionService::class)->importBatch(
                $owner, array_map(fn (array $row) => \App\Data\Transactions\TransactionData::from($row), $args[1]), $args[0]),
            'run' => ['executed' => (new \App\Services\Reconciliation\StatementProcessingRuns())->execute(...$args)],
            default => throw new \LogicException('Unsupported test command.'),
        };
        if ($commitGate !== null) {
            fwrite(STDOUT, "LOCKED\n");
            fflush(STDOUT);
            \Illuminate\Support\Facades\DB::select('SELECT pg_advisory_lock_shared(?)', [$commitGate]);
            \Illuminate\Support\Facades\DB::commit();
            \Illuminate\Support\Facades\DB::select('SELECT pg_advisory_unlock_shared(?)', [$commitGate]);
        }
        $output = ['outcome' => 'ok', 'id' => $result['id'] ?? $result['revision_id'] ?? null,
            'replayed' => $result['replayed'] ?? null, 'executed' => $result['executed'] ?? null];
        if ($command === 'public_fx_receipt') {
            $output['receipt'] = $result;
        }
        if ($command === 'legacy_import') {
            $output['ids'] = $result['transactions']->pluck('id')->all();
        }
    } catch (\Illuminate\Validation\ValidationException) {
        if ($commitGate !== null && \Illuminate\Support\Facades\DB::transactionLevel() > 0) {
            \Illuminate\Support\Facades\DB::rollBack();
        }
        $output = ['outcome' => 'rejected'];
    } finally {
        \Illuminate\Support\Facades\DB::select('SELECT pg_advisory_unlock_shared(?)', [$lock]);
    }
    if ($command === 'public_fx_receipt') {
        $output['selection_calls'] = $selectionCalls;
    }
    fwrite(STDOUT, 'RESULT='.json_encode($output, JSON_THROW_ON_ERROR)."\n");
} catch (\Throwable) {
    fwrite(STDERR, "Independent reconciliation worker failed.\n");
    exit(1);
}
