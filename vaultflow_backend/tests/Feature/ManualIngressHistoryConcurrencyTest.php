<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Accounting\ManualIngressDeclaration;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use App\Services\Accounting\ManualIngressHistory;
use App\Services\Accounting\ManualIngressIdentity;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** Real independent PostgreSQL sessions; synthetic schema only. No issuer. */
final class ManualIngressHistoryConcurrencyTest extends TestCase
{
    private function inSyntheticSchema(\Closure $scenario): void
    {
        self::assertSame('testing', app()->environment());
        self::assertSame('pgsql', config('database.default'));
        self::assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        self::assertSame(0, DB::transactionLevel());
        $original = config('database.connections.pgsql.search_path');
        self::assertSame('public', $original);
        $schema = 'p3_manual_race_'.bin2hex(random_bytes(12));
        self::assertMatchesRegularExpression('/^p3_manual_race_[0-9a-f]{24}$/D', $schema);

        // A newly created schema only; no IF NOT EXISTS/adoption and no
        // migrate:fresh, rollback, trigger bypass or truncation of public data.
        DB::statement('CREATE SCHEMA "'.$schema.'"');
        try {
            config(['database.connections.pgsql.search_path' => $schema]);
            DB::purge('pgsql');
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            self::assertSame([], DB::select('SELECT tablename FROM pg_tables WHERE schemaname = ?', [$schema]));
            $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            self::assertSame(0, DB::transactionLevel());
            $scenario($schema);
        } finally {
            // The immutable history exists only inside this test's newly
            // created schema. Workers have already terminated. Never touch
            // public, an existing schema or a production database.
            DB::purge('pgsql');
            config(['database.connections.pgsql.search_path' => $original]);
            self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame('public', DB::selectOne('SELECT current_schema() AS name')->name);
            DB::statement('DROP SCHEMA "'.$schema.'" CASCADE');
        }
    }

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $source = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic source', 'type' => 'LIQUIDITY']);
        $target = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic target', 'type' => 'LIQUIDITY']);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, new ManualLedgerCommand('open-source', LedgerOperation::Opening,
            $source->id, new MinorAmount(191, 'EUR', 2), '2024-07-01'));
        $journal->post($owner, new ManualLedgerCommand('open-target', LedgerOperation::Opening,
            $target->id, new MinorAmount(23, 'EUR', 2), '2024-07-01'));
        $fields = ['version' => 1, 'operation_id' => (string) Str::uuid(), 'kind' => 'transfer',
            'asset_id' => $source->id, 'amount_minor' => '17', 'currency' => 'EUR', 'scale' => 2,
            'booked_on' => '2024-07-02', 'counter_asset_id' => $target->id,
            'expected_current_minor' => null, 'confirmed' => true];
        return [$owner, $source, $target, $fields];
    }

    private function startPeer(string $schema, User $owner, array $fields, string $action): Process
    {
        $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_manual_ingress_history.php'), $schema],
            base_path(), [
                'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
                'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) config('database.connections.pgsql.host'),
                'DB_PORT' => (string) config('database.connections.pgsql.port'),
                'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
                'DB_PASSWORD' => (string) config('database.connections.pgsql.password'), 'DB_URL' => false,
                'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
            ]);
        $worker->setInput(json_encode(['owner_id' => $owner->id, 'fields' => $fields, 'action' => $action], JSON_THROW_ON_ERROR));
        $worker->setTimeout(30);
        $worker->start();
        try {
            self::assertTrue($worker->waitUntil(static fn ($type, $output) => str_contains($output, 'READY PID=')));
            return $worker;
        } catch (\Throwable $error) {
            $worker->stop(1);
            throw $error;
        }
    }

    private function assertBlocked(Process $worker): void
    {
        self::assertSame(1, preg_match('/READY PID=(\d+)/', $worker->getOutput(), $match));
        $parent = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
        $peer = (int) $match[1];
        self::assertNotSame($parent, $peer);
        $deadline = microtime(true) + 8;
        do {
            $blocked = (bool) DB::selectOne(
                'SELECT CAST(? AS integer) = ANY(pg_blocking_pids(CAST(? AS integer))) AS blocked',
                [$parent, $peer])->blocked;
            if ($blocked || ! $worker->isRunning()) {
                break;
            }
            usleep(20000);
        } while (microtime(true) < $deadline);
        self::assertTrue($blocked, 'Independent peer must actually wait on the retained transaction.');
    }

    private function collectHistoryPeerResult(Process $worker): array
    {
        $worker->wait();
        self::assertTrue($worker->isSuccessful(), 'Independent synthetic history worker failed.');
        self::assertSame(1, preg_match('/RESULT=(\{[^\r\n]+\})/', $worker->getOutput(), $match));
        return json_decode($match[1], true, 16, JSON_THROW_ON_ERROR);
    }

    public function test_history_requires_transaction_and_retains_both_asset_locks(): void
    {
        $this->inSyntheticSchema(function (string $schema): void {
            [$owner, $source, $target, $fields] = $this->fixture();
            $history = app(ManualIngressHistory::class);
            $d = ManualIngressDeclaration::fromFields($fields);
            try {
                $history->inspectLocked($owner, $d);
                self::fail('History inspection accepted without a transaction.');
            } catch (LogicException $error) {
                self::assertSame('Manual ingress history requires a retained transaction.', $error->getMessage());
            }
            $workers = [];
            DB::beginTransaction();
            try {
                self::assertNull($history->inspectLocked($owner, $d));
                foreach (['owner', 'source', 'target'] as $action) {
                    $workers[] = $worker = $this->startPeer($schema, $owner, $fields, $action);
                    $this->assertBlocked($worker);
                }
                DB::commit();
                foreach ($workers as $worker) {
                    self::assertSame(['outcome' => 'locked'], $this->collectHistoryPeerResult($worker));
                }
            } finally {
                if (DB::transactionLevel() > 0) {
                    DB::rollBack();
                }
                foreach ($workers as $worker) {
                    $worker->stop(1);
                }
            }
            $this->assertDatabaseCount('manual_ingress_receipts', 0);
            $this->assertDatabaseCount('ledger_postings', 2);
            $this->assertDatabaseCount('transactions', 0);
        });
    }

    public function test_history_refuses_nested_savepoint_and_non_read_committed_snapshot(): void
    {
        $this->inSyntheticSchema(function (string $schema): void {
            [$owner, $source, $target, $fields] = $this->fixture();
            $history = app(ManualIngressHistory::class);
            $d = ManualIngressDeclaration::fromFields($fields);
            DB::beginTransaction();
            try {
                self::assertNull($history->inspectLocked($owner, $d));
                try {
                    DB::transaction(fn () => $history->inspectLocked($owner, $d));
                    self::fail('History inspection accepted inside a nested savepoint.');
                } catch (LogicException $error) {
                    self::assertSame('Manual ingress history requires a retained transaction.', $error->getMessage());
                }
                self::assertSame(1, DB::transactionLevel());
                self::assertNull($history->inspectLocked($owner, $d));
            } finally {
                DB::rollBack();
            }

            foreach (['REPEATABLE READ', 'SERIALIZABLE'] as $isolation) {
                DB::beginTransaction();
                try {
                    DB::statement('SET TRANSACTION ISOLATION LEVEL '.$isolation);
                    try {
                        $history->inspectLocked($owner, $d);
                        self::fail('History inspection accepted a non-read-committed snapshot.');
                    } catch (LogicException $error) {
                        self::assertSame('Manual ingress history requires a retained transaction.', $error->getMessage());
                    }
                } finally {
                    DB::rollBack();
                }
            }

            $this->assertDatabaseCount('manual_ingress_receipts', 0);
            $this->assertDatabaseCount('ledger_postings', 2);
            $this->assertDatabaseCount('transactions', 0);
            self::assertSame(191, app(LedgerJournal::class)->balance($owner, $source->id)->minor);
            self::assertSame(23, app(LedgerJournal::class)->balance($owner, $target->id)->minor);
        });
    }

    public function test_private_persistence_core_uses_caller_transaction_and_receipt_is_atomic(): void
    {
        $this->inSyntheticSchema(function (string $schema): void {
            [$owner, $source, $target, $fields] = $this->fixture();
            $journal = app(LedgerJournal::class);
            $history = app(ManualIngressHistory::class);
            $d = ManualIngressDeclaration::fromFields($fields);
            $keys = app(ManualIngressIdentity::class)->keys((int) $owner->id, $d);
            $command = new ManualLedgerCommand($keys['operation_key'], $d->kind, $d->assetId,
                $d->amount, $d->bookedOn, $d->counterAssetId, $d->expectedCurrentMinor);

            // Test-only invocation of the private core, not an authenticated
            // command, public method, or alternative production issuer.
            $core = new \ReflectionMethod(LedgerJournal::class, 'persistWithinTransaction');
            try {
                $core->invoke($journal, $owner, $command, $keys['journal_digest']);
                self::fail('Persistence accepted without a caller transaction.');
            } catch (LogicException $error) {
                self::assertSame('Ledger persistence requires an active caller transaction.', $error->getMessage());
            }

            // Fail the actual receipt FK after a real canonical movement.
            // The caller must roll back both legs, not commit the first write.
            foreach ([false, true] as $validReceipt) {
                $postingId = null;
                try {
                    DB::transaction(function () use ($owner, $journal, $history, $d, $keys, $command, $core, $validReceipt, &$postingId): void {
                        self::assertSame(1, DB::transactionLevel());
                        self::assertNull($history->inspectLocked($owner, $d));
                        $posted = $core->invoke($journal, $owner, $command, $keys['journal_digest']);
                        self::assertSame(1, DB::transactionLevel());
                        self::assertFalse($posted->replayed);
                        $postingId = $posted->postingId;
                        DB::table('manual_ingress_receipts')->insert([
                            'user_id' => $owner->id, 'operation_id' => $d->operationId,
                            'declaration_digest' => $d->declarationDigest, 'operation_key' => $keys['operation_key'],
                            'journal_digest' => $keys['journal_digest'], 'kind' => 'transfer',
                            'posting_id' => $validReceipt ? $postingId : (string) Str::uuid(),
                            'contract_version' => 1,
                        ]);
                        self::assertSame($postingId, $history->inspectLocked($owner, $d));
                    }, 1);
                    self::assertTrue($validReceipt, 'Invalid receipt committed.');
                } catch (\Illuminate\Database\QueryException $error) {
                    self::assertFalse($validReceipt);
                    self::assertSame('23503', (string) $error->getCode());
                }
                self::assertNotNull($postingId);
                self::assertSame(0, DB::transactionLevel());
                $this->assertDatabaseCount('manual_ingress_receipts', $validReceipt ? 1 : 0);
                $this->assertDatabaseCount('ledger_postings', $validReceipt ? 3 : 2);
                self::assertSame($validReceipt ? 174 : 191, $journal->balance($owner, $source->id)->minor);
                self::assertSame($validReceipt ? 40 : 23, $journal->balance($owner, $target->id)->minor);
                self::assertSame($validReceipt ? $postingId : null,
                    DB::transaction(fn () => $history->inspectLocked($owner, $d), 1));
                $this->assertDatabaseCount('transactions', 0);
                $this->assertDatabaseCount('ledger_posting_sources', 0);
            }
        });
    }

    public function test_waiting_inspection_observes_committed_pair_but_not_rolled_back_pair(): void
    {
        $this->inSyntheticSchema(function (string $schema): void {
            [$owner, $source, $target, $fields] = $this->fixture();
            $history = app(ManualIngressHistory::class);
            $d = ManualIngressDeclaration::fromFields($fields);
            $keys = app(ManualIngressIdentity::class)->keys((int) $owner->id, $d);
            foreach ([false, true] as $commit) {
                $worker = null;
                DB::beginTransaction();
                try {
                    self::assertNull($history->inspectLocked($owner, $d));
                    // Synthetic SQL fixture only. No application issuer or auth bypass.
                    $id = (string) Str::uuid();
                    DB::table('ledger_postings')->insert([
                        'id' => $id, 'user_id' => $owner->id, 'operation_key' => $keys['operation_key'],
                        'payload_digest' => $keys['journal_digest'], 'kind' => 'transfer',
                        'asset_id' => $source->id, 'delta_minor' => -17,
                        'counter_asset_id' => $target->id, 'counter_delta_minor' => 17,
                        'currency' => 'EUR', 'currency_scale' => 2, 'booked_on' => $d->bookedOn,
                        'effective_on' => $d->bookedOn, 'provenance' => 'manual_declared', 'contract_version' => 1,
                    ]);
                    DB::table('manual_ingress_receipts')->insert([
                        'user_id' => $owner->id, 'operation_id' => $d->operationId,
                        'declaration_digest' => $d->declarationDigest, 'operation_key' => $keys['operation_key'],
                        'journal_digest' => $keys['journal_digest'], 'kind' => 'transfer',
                        'posting_id' => $id, 'contract_version' => 1,
                    ]);
                    $worker = $this->startPeer($schema, $owner, $fields, 'inspect');
                    $this->assertBlocked($worker);
                    if ($commit) {
                        DB::commit();
                    } else {
                        DB::rollBack();
                    }
                    self::assertSame(['outcome' => 'inspected', 'posting_id' => $commit ? $id : null],
                        $this->collectHistoryPeerResult($worker));
                } finally {
                    if (DB::transactionLevel() > 0) {
                        DB::rollBack();
                    }
                    $worker?->stop(1);
                }
                $this->assertDatabaseCount('manual_ingress_receipts', $commit ? 1 : 0);
                $this->assertDatabaseCount('ledger_postings', $commit ? 3 : 2);
                self::assertSame($commit ? 174 : 191, app(LedgerJournal::class)->balance($owner, $source->id)->minor);
                self::assertSame($commit ? 40 : 23, app(LedgerJournal::class)->balance($owner, $target->id)->minor);
                $this->assertDatabaseCount('transactions', 0);
                $this->assertDatabaseCount('ledger_posting_sources', 0);
            }
        });
    }
}
