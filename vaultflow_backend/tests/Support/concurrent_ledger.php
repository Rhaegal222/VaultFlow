<?php

declare(strict_types=1);

use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'vaultflow_test'
    || config('database.connections.pgsql.url')) {
    exit(2);
}
try {
    $owner = User::findOrFail((int) $argv[1]);
    $lock = (int) $argv[2];
    $command = $argv[3];
    $args = json_decode($argv[4], true, 512, JSON_THROW_ON_ERROR);
    $journal = app(LedgerJournal::class);
    fwrite(STDOUT, "READY\n");
    fflush(STDOUT);
    DB::select('SELECT pg_advisory_lock_shared(?)', [$lock]);
    try {
        $receipt = match ($command) {
            'post' => $journal->post($owner, new ManualLedgerCommand($args[0], LedgerOperation::from($args[1]), $args[2], new MinorAmount($args[3], 'EUR', 2), '2025-01-02', null, $args[4])),
            'close' => (function () use ($owner, $args) {
                $result = app(\App\Services\Accounting\AccountingPeriodService::class)->closeJournalMonth($owner, $args[0], '2025-01', 'close-jan', 'Synthetic race closure');
                return new \App\Data\Reconciliation\PostingReceipt($result['id'], $result['replayed']);
            })(),
            'reverse' => $journal->reverse($owner, $args[0], $args[1], '2025-01-03', 'Synthetic race correction'),
            'classify', 'refund-link', 'refund-reaffirm' => (function () use ($owner, $command, $args) {
                $result = match ($command) {
                    'classify' => app(\App\Services\Accounting\EconomicClassificationRegistry::class)->manual(
                        $owner, $args[0], $args[1], $args[2], $args[3], 'Synthetic race classification'),
                    'refund-link' => app(\App\Services\Accounting\RefundLinkRegistry::class)->link(
                        $owner, $args[0], $args[1], $args[2], $args[3], $args[4], 'Synthetic race link'),
                    'refund-reaffirm' => app(\App\Services\Accounting\RefundLinkRegistry::class)->reaffirm(
                        $owner, $args[0], $args[1], $args[2], $args[3], $args[4], 'Synthetic race reaffirmation'),
                };

                return new \App\Data\Reconciliation\PostingReceipt($result['id'], $result['replayed']);
            })(),
            default => throw new LogicException('Unsupported test command.'),
        };
        $output = ['outcome' => 'ok', 'id' => $receipt->postingId, 'replayed' => $receipt->replayed];
    } catch (ValidationException) {
        $output = ['outcome' => 'rejected'];
    } finally {
        DB::select('SELECT pg_advisory_unlock_shared(?)', [$lock]);
    }
    fwrite(STDOUT, 'RESULT='.json_encode($output, JSON_THROW_ON_ERROR)."\n");
} catch (Throwable) {
    fwrite(STDERR, "Independent ledger worker failed.\n");
    exit(1);
}
