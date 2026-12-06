<?php

declare(strict_types=1);

// Test-only independent PostgreSQL worker; never connect to a runtime database.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'vaultflow_test'
    || config('database.connections.pgsql.url')) {
    exit(2);
}

use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Accounting\HeldRevisionConsumption;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\ReviewedSalaryPayrollLink;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

try {
    $owner = User::findOrFail((int) $argv[1]);
    $command = $argv[2];
    $args = json_decode($argv[3], true, 512, JSON_THROW_ON_ERROR);
    $gate = isset($argv[4]) ? (int) $argv[4] : null;
    fwrite(STDOUT, 'READY PID='.DB::selectOne('SELECT pg_backend_pid() AS pid')->pid."\n");
    fflush(STDOUT);
    if ($gate !== null) {
        DB::beginTransaction();
    }

    try {
        $locks = [];
        $scopeReads = 0;
        if ($command === 'consume') {
            DB::enableQueryLog();
            try {
                $report = app(HeldRevisionConsumption::class)->inspectVerified($owner, ...$args);
            } finally {
                foreach (DB::getQueryLog() as $query) {
                    $sql = strtolower($query['query']);
                    if (str_contains($sql, ' union ') && str_contains($sql, 'statement_imports')
                        && str_contains($sql, 'salary_payroll_links')) {
                        $scopeReads++;
                    }
                    if (preg_match('/\bfrom "([a-z_]+)".*\bfor update\b/i', $query['query'], $parts)) {
                        $locks[] = ['table' => $parts[1], 'ids' => $parts[1] === 'financial_documents'
                            ? array_values(array_filter($query['bindings'], static fn ($value) => is_string($value)
                                && \Illuminate\Support\Str::isUuid($value))) : []];
                    }
                }
                DB::disableQueryLog();
                DB::flushQueryLog();
            }
            $result = ['outcome' => 'ok', 'report' => $report, 'locks' => $locks, 'scope_reads' => $scopeReads];
        } elseif ($command === 'link') {
            $link = app(ReviewedSalaryPayrollLink::class)->link($owner, ...$args);
            $result = ['outcome' => 'ok', 'id' => $link['id']];
        } elseif (in_array($command, ['statement', 'payroll'], true)) {
            $result = DB::transaction(function () use ($owner, $command, $args): array {
                [$documentId, $expectedRevision, $targetId] = $args;
                $document = FinancialDocument::query()->where('user_id', $owner->id)
                    ->whereKey($documentId)->lockForUpdate()->firstOrFail();
                if ((int) $document->revision !== $expectedRevision || $document->status !== 'validated') {
                    throw ValidationException::withMessages(['revision' => 'Synthetic revision changed.']);
                }
                // Synthetic transition, then the real processing/review and producer services.
                DB::table('financial_documents')->where('id', $documentId)->update(['status' => 'pending']);
                app(DocumentProcessingService::class)->process($owner, $documentId);
                app(DocumentReviewService::class)->decide($owner, $documentId, $expectedRevision + 1, 'confirm');
                if ($command === 'statement') {
                    $import = app(StatementImportApplication::class)->import($owner, $documentId, $expectedRevision + 1, $targetId);
                    return ['outcome' => 'ok', 'id' => $import->id];
                }
                $link = app(ReviewedSalaryPayrollLink::class)->link($owner, $targetId, $documentId,
                    $expectedRevision + 1, $args[3], 'EUR', 'Synthetic reviewed reassociation');
                return ['outcome' => 'ok', 'id' => $link['id']];
            }, 3);
        } else {
            throw new \LogicException('Unsupported test command.');
        }
        if ($gate !== null) {
            fwrite(STDOUT, "LOCKED\n");
            fflush(STDOUT);
            DB::select('SELECT pg_advisory_lock_shared(?)', [$gate]);
            DB::commit();
            DB::select('SELECT pg_advisory_unlock_shared(?)', [$gate]);
        }
    } catch (ValidationException) {
        if ($gate !== null && DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        $result = ['outcome' => 'rejected', 'locks' => $locks, 'scope_reads' => $scopeReads];
    }
    fwrite(STDOUT, 'RESULT='.json_encode($result, JSON_THROW_ON_ERROR)."\n");
} catch (\Throwable) {
    fwrite(STDERR, "Independent verified-consumption worker failed.\n");
    exit(1);
}
