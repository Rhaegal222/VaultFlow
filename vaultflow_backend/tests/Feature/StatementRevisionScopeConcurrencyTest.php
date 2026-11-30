<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\FinancialDocument;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\ReviewedSalaryPayrollLink;
use App\Services\Reconciliation\SalaryObligationRegistry;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StatementRevisionReview;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class StatementRevisionScopeConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    private function confirmed(User $owner, string $text): string
    {
        $doc = app(DocumentIngestionService::class)->ingest($owner,
            UploadedFile::fake()->createWithContent('synthetic-scope.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        return $doc->id;
    }

    private function reject(\Closure $operation): void
    {
        try {
            $operation();
            self::fail('Unexpected scope acceptance.');
        } catch (ValidationException) {
            self::assertTrue(true);
        }
    }

    private function startBlockedWorker(?Process &$worker, User $owner, string $importId, array $scope, int $parentPid): void
    {
        $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_revision_scope.php'),
            (string) $owner->id, $importId, $scope['current_extraction_id'], $scope['graph_fingerprint']],
            base_path(), [
                'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
                'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) config('database.connections.pgsql.host'),
                'DB_PORT' => (string) config('database.connections.pgsql.port'),
                'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
                'DB_PASSWORD' => (string) config('database.connections.pgsql.password'),
                'DB_URL' => false, 'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
            ]);
        $worker->setTimeout(25);
        $worker->start();
        self::assertTrue($worker->waitUntil(static fn ($type, $output) => preg_match('/PID=\d+\n/', $output) === 1));
        self::assertSame(1, preg_match('/PID=(\d+)/', $worker->getOutput(), $match));
        $child = (int) $match[1];
        self::assertNotSame($parentPid, $child);
        $blocked = false;
        for ($i = 0; $i < 100; $i++) {
            $wait = DB::selectOne('SELECT CAST(? AS integer) = ANY(pg_blocking_pids(CAST(? AS integer))) AS blocked', [$parentPid, $child]);
            if ($wait->blocked === true || $wait->blocked === 't' || $wait->blocked === 1) {
                $blocked = true;
                break;
            }
            usleep(50000);
        }
        self::assertTrue($blocked, 'Independent scope worker did not wait for the expected peer.');
    }

    public function test_strict_scope_rejects_ambient_and_changed_union_after_actual_owner_lock_wait(): void
    {
        self::assertSame('pgsql', config('database.default'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        self::assertSame(0, DB::transactionLevel());
        $owner = User::factory()->create();
        try {
            $account = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic scope account', 'type' => 'LIQUIDITY']);
            $bank = $this->confirmed($owner, "BancoPosta\nEstratto conto\nPeriodo: 01/09/2044 - 30/09/2044\nValuta: EUR\nSaldo iniziale: 5,91\nSaldo finale: 4,68\nTotale entrate: 0,00\nTotale uscite: 1,23\n10/09/2044|10/09/2044|Synthetic debit|1,23|");
            $importer = app(StatementImportApplication::class);
            $old = $importer->import($owner, $bank, 1, $account->id);
            // Existing producer fixture technique: simulate explicit pending status, not financial authority.
            DB::table('financial_documents')->where('id', $bank)->update(['status' => 'pending']);
            app(DocumentProcessingService::class)->process($owner, $bank);
            app(DocumentReviewService::class)->decide($owner, $bank, 2, 'confirm');
            $new = $importer->import($owner, $bank, 2, $account->id);
            $oldRow = DB::table('statement_import_rows')->where('statement_import_id', $old->id)->value('id');
            $newRow = DB::table('statement_import_rows')->where('statement_import_id', $new->id)->value('id');
            $review = app(StatementRevisionReview::class);
            $review->record($owner, $new->id, $old->id, [$newRow => $oldRow], [], 'Synthetic correspondence');
            $scope = $review->consumptionScope($owner, $new->id);
            self::assertNotNull($scope);

            $inspect = fn () => $review->withVerifiedConsumptionScope($owner, $new->id,
                $scope['current_extraction_id'], $scope['graph_fingerprint'],
                fn (array $verified) => [DB::transactionLevel(), $verified], requireRoot: true);
            self::assertSame([1, $scope], $inspect());
            self::assertSame(0, DB::transactionLevel());
            DB::beginTransaction();
            try {
                $this->reject($inspect);
                self::assertSame(1, DB::transactionLevel());
            } finally {
                DB::rollBack();
            }

            // Wrong transaction isolation must fail before invoking the callback.
            DB::statement('SET SESSION CHARACTERISTICS AS TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            try {
                $this->reject($inspect);
                self::assertSame(0, DB::transactionLevel());
            } finally {
                DB::statement('SET SESSION CHARACTERISTICS AS TRANSACTION ISOLATION LEVEL READ COMMITTED');
            }
            self::assertSame([1, $scope], $inspect());

            $registry = new SalaryObligationRegistry();
            $employment = (string) Str::uuid();
            $registry->declareEmployment($owner, $employment, (string) Str::uuid());
            $obligation = $registry->record($owner, $employment, '2044-09', 'regular',
                null, null, '2044-09-01', 0, 'Synthetic obligation');
            $payroll = $this->confirmed($owner, "Busta paga\nCompetenza: 09/2044\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 13,42\nNetto a pagare: 9,17");
            $parentPid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;

            // Both rollback and commit schedules: child discovers the original union
            // and waits for the owner lock held by the parent. Only a committed
            // expansion must invalidate that discovered union.
            foreach ([false, true] as $commit) {
                $worker = null;
                DB::beginTransaction();
                try {
                    FinancialDocument::query()->whereKey($payroll)->lockForUpdate()->firstOrFail();
                    User::query()->whereKey($owner->id)->lockForUpdate()->firstOrFail();
                    $this->startBlockedWorker($worker, $owner, $new->id, $scope, $parentPid);
                    $link = (new ReviewedSalaryPayrollLink())->link($owner, $obligation['obligation_id'], $payroll,
                        1, 0, 'EUR', 'Synthetic payroll association');
                    self::assertFalse($link['replayed']);
                    if ($commit) {
                        DB::commit();
                    } else {
                        DB::rollBack();
                    }
                    $worker->wait();
                    self::assertTrue($worker->isSuccessful(), 'Independent scope worker failed.');
                    self::assertStringContainsString($commit ? "DENIED\n" : "ACCEPTED\n", $worker->getOutput());
                    $this->assertDatabaseCount('salary_payroll_links', $commit ? 1 : 0);
                } finally {
                    if (DB::transactionLevel() > 0) {
                        DB::rollBack();
                    }
                    $worker?->stop(1);
                }
            }
            // A new explicit inspection sees the expanded union; bank graph identity is unchanged.
            self::assertSame([1, $scope], $inspect());

            // Same complete document union, different current extraction. The
            // worker waits for the bank row itself; a committed reprocess must
            // invalidate its old pin even when membership is unchanged.
            foreach ([false, true] as $commit) {
                $worker = null;
                DB::beginTransaction();
                try {
                    FinancialDocument::query()->whereKey($bank)->lockForUpdate()->firstOrFail();
                    $this->startBlockedWorker($worker, $owner, $new->id, $scope, $parentPid);
                    // Synthetic transition setup, matching the fixture above.
                    DB::table('financial_documents')->where('id', $bank)->update(['status' => 'pending']);
                    $processed = app(DocumentProcessingService::class)->process($owner, $bank);
                    self::assertSame(3, (int) $processed->revision);
                    app(DocumentReviewService::class)->decide($owner, $bank, 3, 'confirm');
                    if ($commit) {
                        DB::commit();
                    } else {
                        DB::rollBack();
                    }
                    $worker->wait();
                    self::assertTrue($worker->isSuccessful(), 'Independent scope worker failed.');
                    self::assertStringContainsString($commit ? "DENIED\n" : "ACCEPTED\n", $worker->getOutput());
                    self::assertSame($commit ? 3 : 2, (int) FinancialDocument::findOrFail($bank)->revision);
                    self::assertSame(0, DB::transactionLevel());
                    $this->assertDatabaseCount('statement_revision_activation_intents', 0);
                    $this->assertDatabaseCount('transactions', 0);
                } finally {
                    if (DB::transactionLevel() > 0) {
                        DB::rollBack();
                    }
                    $worker?->stop(1);
                }
            }
            self::assertNull($review->consumptionScope($owner, $new->id));
            $this->reject($inspect);
            self::assertSame('revision_review_recorded', $review->status($owner, $new->id)['status']);
            $this->assertDatabaseCount('statement_revision_reviews', 1);
            $this->assertDatabaseCount('statement_revision_activation_intents', 0);
            $this->assertDatabaseCount('transactions', 0);
        } finally {
            // Only the independently fabricated test owner is removed, through
            // the supported owner cascade before DatabaseMigrations rolls back.
            // Never disable immutable evidence guards or truncate these tables.
            User::query()->whereKey($owner->id)->delete();
        }
        $this->assertDatabaseCount('statement_revision_reviews', 0);
        $this->assertDatabaseCount('salary_payroll_links', 0);
    }
}
