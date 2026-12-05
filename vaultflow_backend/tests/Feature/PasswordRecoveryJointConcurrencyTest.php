<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Auth\DeviceSessionService;
use App\Services\Auth\PasswordRecoveryAdmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\Process\Process;
use Tests\Support\SyntheticPostgresDatabase;
use Tests\TestCase;

final class PasswordRecoveryJointConcurrencyTest extends TestCase
{
    private function isolated(\Closure $scenario): void
    {
        SyntheticPostgresDatabase::run(function () use ($scenario): void {
            self::assertSame(SyntheticPostgresDatabase::current(),
                DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame(0, DB::transactionLevel());
            $this->artisan('migrate', ['--force' => true])->assertExitCode(0);
            config(['session.driver' => 'database', 'session.connection' => null, 'session.table' => 'sessions']);
            $scenario();
            self::assertSame(0, DB::transactionLevel());
            self::assertFalse(DB::connection()->getPdo()->inTransaction());
        });
    }

    private function start(array $input): Process
    {
        $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_password_recovery_joint.php')],
            base_path(), array_replace(SyntheticPostgresDatabase::workerEnvironment(), ['APP_ENV' => 'testing']));
        $worker->setTimeout(50);
        $worker->setInput(json_encode($input, JSON_THROW_ON_ERROR));
        SyntheticPostgresDatabase::trackWorker($worker);
        $worker->start();
        return $worker;
    }

    private function ready(Process $worker): int
    {
        $buffer = $worker->getOutput();
        if (preg_match('/^READY ([0-9]+)\n/m', $buffer, $matches) === 1) {
            return (int) $matches[1];
        }
        self::assertTrue($worker->waitUntil(function ($type, $output) use (&$buffer): bool {
            if ($type === Process::OUT) {
                $buffer .= $output;
            }
            return preg_match('/^READY ([0-9]+)\n/m', $buffer) === 1;
        }), 'Worker must preload its own authenticated context.');
        self::assertSame(1, preg_match('/^READY ([0-9]+)\n/m', $buffer, $matches));
        return (int) $matches[1];
    }

    private function finish(Process $worker): string
    {
        self::assertSame(0, $worker->wait(), 'Independent synthetic worker failed.');
        self::assertSame(1, preg_match('/^READY [0-9]+\n(admitted|limited|created|replayed|recovered|denied|browser-denied|mail-delivered|mail-expired|rotated|revoked)\n$/D',
            $worker->getOutput(), $matches));
        return $matches[1];
    }

    private function blockedBy(int $waiter, int $blocker): void
    {
        $deadline = hrtime(true) + 10_000_000_000;
        do {
            $blocked = DB::selectOne('SELECT ?::integer = ANY(pg_blocking_pids(?::integer)) AS blocked',
                [$blocker, $waiter])->blocked;
            if (in_array($blocked, [true, 1, '1', 't'], true)) {
                return;
            }
            usleep(20_000);
        } while (hrtime(true) < $deadline);
        self::fail('Expected independently observed PostgreSQL blocking relationship.');
    }

    private function fixture(bool $family = false, ?\DateTimeInterface $expires = null): array
    {
        $owner = User::factory()->create(['password' => 'Synthetic-old-2026!']);
        $other = User::factory()->create();
        $foreign = $other->createToken('Synthetic foreign', ['*'], now()->addHour())->plainTextToken;
        $bearer = $family
            ? app(DeviceSessionService::class)->issue($owner, 'Synthetic family')['access_token']
            : $owner->createToken('Synthetic legacy', ['*'], $expires ?? now()->addHour())->plainTextToken;
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic account', 'type' => 'LIQUIDITY']);
        $operation = (string) Str::uuid();
        $row = ['date' => '2048-05-01', 'amount' => 17, 'currency' => 'EUR', 'type' => 'INCOME',
            'description' => 'Synthetic concurrent import', 'to_asset_id' => $asset->id];
        $proof = ['email' => $owner->email, 'token' => Password::broker('users')->createToken($owner),
            'password' => 'Synthetic-new-2026!', 'password_confirmation' => 'Synthetic-new-2026!'];
        return [$owner, $foreign, $asset, ['mode' => 'import', 'owner' => $owner->id,
            'bearer' => $bearer, 'operation' => $operation, 'row' => $row],
            ['mode' => 'recover', 'owner' => $owner->id, 'proof' => $proof]];
    }

    private function assertFinancialCounts(int $rows, int $receipts): void
    {
        $this->assertDatabaseCount('transactions', $rows);
        $this->assertDatabaseCount('legacy_transaction_import_receipts', $receipts);
        foreach (['ledger_accounts', 'ledger_postings', 'ledger_posting_sources',
            'salary_receipt_allocations', 'p2_active_movement_reservations'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    public function test_shared_admission_allows_exactly_five_concurrent_account_attempts(): void
    {
        $this->isolated(function (): void {
            // Different PHP processes and origins, same canonical account.
            // Start all processes before waiting for individual results.
            $workers = [];
            for ($i = 1; $i <= 8; $i++) {
                $workers[] = $this->start(['mode' => 'admission', 'email' => 'synthetic@example.test',
                    'ip' => '192.0.2.'.$i]);
            }
            $pids = array_map(fn (Process $worker) => $this->ready($worker), $workers);
            self::assertCount(8, array_unique($pids));
            $statuses = array_count_values(array_map(fn (Process $worker) => $this->finish($worker), $workers));
            self::assertSame(5, $statuses['admitted'] ?? 0);
            self::assertSame(3, $statuses['limited'] ?? 0);
            self::assertSame(8, (int) DB::table('password_recovery_rate_buckets')->where('bucket', 'global')->value('attempts'));
        });
    }

    public function test_recovery_winning_owner_lock_denies_preloaded_import_and_replay(): void
    {
        $this->isolated(function (): void {
            foreach ([false, true] as $family) {
                foreach ([false, true] as $replay) {
                    [$owner, $foreign, $asset, $import, $recover] = $this->fixture($family);
                    $beforeRows = DB::table('transactions')->count();
                    $beforeReceipts = DB::table('legacy_transaction_import_receipts')->count();
                    if ($replay) {
                        $existing = $this->start($import);
                        $this->ready($existing);
                        self::assertSame('created', $this->finish($existing));
                        $beforeRows++;
                        $beforeReceipts++;
                    }
                    $parentPid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
                    DB::beginTransaction();
                    try {
                        User::query()->whereKey($owner->id)->lockForUpdate()->firstOrFail();
                        $worker = $this->start($import);
                        $pid = $this->ready($worker);
                        self::assertNotSame($parentPid, $pid);
                        $this->blockedBy($pid, $parentPid);
                        self::assertSame(Password::PASSWORD_RESET,
                            app(DeviceSessionService::class)->recoverPassword($recover['proof']));
                        DB::commit();
                    } finally {
                        if (DB::transactionLevel() > 0) {
                            DB::rollBack();
                        }
                    }
                    self::assertSame('denied', $this->finish($worker));
                    self::assertNull(PersonalAccessToken::findToken($import['bearer']));
                    self::assertNotNull(PersonalAccessToken::findToken($foreign));
                    $this->assertFinancialCounts($beforeRows, $beforeReceipts);
                }
            }
        });
    }

    public function test_recovery_rollback_preserves_credential_and_allows_waiting_import(): void
    {
        $this->isolated(function (): void {
            [$owner, $foreign, $asset, $import, $recover] = $this->fixture(true);
            $parentPid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
            DB::beginTransaction();
            try {
                User::query()->whereKey($owner->id)->lockForUpdate()->firstOrFail();
                $worker = $this->start($import);
                $this->blockedBy($this->ready($worker), $parentPid);
                self::assertSame(Password::PASSWORD_RESET,
                    app(DeviceSessionService::class)->recoverPassword($recover['proof']));
                DB::rollBack();
            } finally {
                if (DB::transactionLevel() > 0) {
                    DB::rollBack();
                }
            }
            self::assertSame('created', $this->finish($worker));
            self::assertNotNull(PersonalAccessToken::findToken($import['bearer']));
            $this->assertDatabaseHas('password_reset_tokens', ['email' => $owner->email]);
            $this->assertFinancialCounts(1, 1);
            $replay = $this->start($import);
            $this->ready($replay);
            self::assertSame('replayed', $this->finish($replay));
            $this->assertFinancialCounts(1, 1);
        });
    }

    public function test_import_winning_owner_lock_commits_once_before_recovery(): void
    {
        $this->isolated(function (): void {
            [$owner, $foreign, $asset, $import, $recover] = $this->fixture(true);
            $this->withAssetGate($asset, function (int $gatePid, $release) use ($import, $recover): void {
                $writer = $this->start($import);
                $writerPid = $this->ready($writer);
                $this->blockedBy($writerPid, $gatePid);
                $reset = $this->start($recover);
                $this->blockedBy($this->ready($reset), $writerPid);
                $release();
                self::assertSame('created', $this->finish($writer));
                self::assertSame('recovered', $this->finish($reset));
            });
            self::assertNull(PersonalAccessToken::findToken($import['bearer']));
            self::assertNotNull(PersonalAccessToken::findToken($foreign));
            $this->assertFinancialCounts(1, 1);
        });
    }

    public function test_expiry_while_waiting_for_asset_rolls_back_batch_and_receipt(): void
    {
        $this->isolated(function (): void {
            // Use an actual persisted expiration and observe the wait before it.
            $expires = now()->addSeconds(15)->startOfSecond();
            [$owner, $foreign, $asset, $import] = $this->fixture(false, $expires);
            $this->withAssetGate($asset, function (int $gatePid, $release) use ($import, $expires): void {
                $writer = $this->start($import);
                $this->blockedBy($this->ready($writer), $gatePid);
                self::assertTrue(now()->lt($expires), 'Worker must reach asset gate before expiry.');
                $this->awaitPersistedExpiry($expires);
                $release();
                self::assertSame('denied', $this->finish($writer));
            });
            self::assertNotNull(PersonalAccessToken::findToken($import['bearer']));
            self::assertNotNull(PersonalAccessToken::findToken($foreign));
            $this->assertFinancialCounts(0, 0);
        });
    }


    public function test_expiry_at_receipt_write_rolls_back_already_staged_legacy_rows(): void
    {
        $this->isolated(function (): void {
            $expires = now()->addSeconds(15)->startOfSecond();
            [$owner, $foreign, $asset, $import] = $this->fixture(false, $expires);
            $name = 'p5_recovery_receipt_gate';
            config(['database.connections.'.$name => config('database.connections.pgsql')]);
            $gate = DB::connection($name);
            try {
                self::assertSame(SyntheticPostgresDatabase::current(),
                    $gate->selectOne('SELECT current_database() AS name')->name);
                $gatePid = (int) $gate->selectOne('SELECT pg_backend_pid() AS pid')->pid;
                $gate->beginTransaction();
                // SHARE permits the historical receipt probe, but blocks the
                // RowExclusiveLock needed only when the new receipt is inserted.
                $gate->statement('LOCK TABLE legacy_transaction_import_receipts IN SHARE MODE');
                $writer = $this->start($import);
                $pid = $this->ready($writer);
                $this->blockedBy($pid, $gatePid);
                $waiting = DB::selectOne("SELECT EXISTS (SELECT 1 FROM pg_locks WHERE pid = ?
                    AND relation = 'legacy_transaction_import_receipts'::regclass
                    AND mode = 'RowExclusiveLock' AND NOT granted) AS waiting", [$pid])->waiting;
                self::assertContains($waiting, [true, 1, '1', 't']);
                self::assertTrue(now()->lt($expires));
                $this->assertFinancialCounts(0, 0);
                $this->awaitPersistedExpiry($expires);
                $gate->commit();
                self::assertSame('denied', $this->finish($writer));
                $this->assertFinancialCounts(0, 0);
                self::assertNotNull(PersonalAccessToken::findToken($import['bearer']));
                self::assertNotNull(PersonalAccessToken::findToken($foreign));
            } finally {
                if ($gate->transactionLevel() > 0) {
                    $gate->rollBack();
                }
                DB::purge($name);
                config(['database.connections.'.$name => null]);
            }
        });
    }

    public function test_independent_preloaded_browser_cannot_restore_revoked_identity(): void
    {
        $this->isolated(function (): void {
            [$owner, $foreign, $asset, $import, $recover] = $this->fixture();
            $session = Str::random(40);
            $guard = app('auth')->guard('web');
            DB::table('sessions')->insert(['id' => $session, 'user_id' => $owner->id,
                'payload' => base64_encode(serialize([$guard->getName() => $owner->id,
                    'password_hash_web' => $guard->hashPasswordForCookie($owner->password)])),
                'last_activity' => now()->timestamp]);
            $gate = random_int(1, PHP_INT_MAX);
            $parentPid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
            DB::select('SELECT pg_advisory_lock(?)', [$gate]);
            try {
                $browser = $this->start(['mode' => 'browser', 'owner' => $owner->id,
                    'session' => $session, 'gate' => $gate]);
                $pid = $this->ready($browser);
                $this->blockedBy($pid, $parentPid);
                self::assertSame(Password::PASSWORD_RESET,
                    app(DeviceSessionService::class)->recoverPassword($recover['proof']));
                $this->assertDatabaseMissing('sessions', ['id' => $session]);
            } finally {
                DB::select('SELECT pg_advisory_unlock(?)', [$gate]);
            }
            self::assertSame('browser-denied', $this->finish($browser));
            $this->assertDatabaseMissing('sessions', ['id' => $session]);
            self::assertNotNull(PersonalAccessToken::findToken($foreign));
        });
    }


    public function test_t1_historical_match_is_reauthorized_and_staged_pairs_roll_back(): void
    {
        $this->isolated(function (): void {
            foreach ([false, true] as $family) {
                // Positive control: the historical row is truly eligible and
                // the same matcher produces reciprocal flags and a receipt.
                [$owner, $foreign, $asset, $import] = $this->fixture($family);
                [$history, $historicalAsset] = $this->seedHistoricalPair($owner);
                $canonical = $this->canonicalFingerprint();
                $worker = $this->start($import);
                $this->ready($worker);
                self::assertSame('created', $this->finish($worker));
                $receipt = $this->readReceipt($owner, $import['operation']);
                self::assertSame(2, $receipt['matched_count']);
                self::assertCount(1, $receipt['ids']);
                $this->assertDatabaseHas('transactions', ['id' => $history->id,
                    'matched_transfer_id' => $receipt['ids'][0], 'is_internal_transfer' => true]);
                $this->assertDatabaseHas('transactions', ['id' => $receipt['ids'][0],
                    'matched_transfer_id' => $history->id, 'is_internal_transfer' => true]);
                self::assertSame($canonical, $this->canonicalFingerprint());

                foreach (['historical-asset', 'receipt'] as $kind) {
                    [$owner, $foreign, $asset, $import] = $this->fixture($family);
                    [$history, $historicalAsset] = $this->seedHistoricalPair($owner);
                    $before = $this->financialFingerprint();
                    $expires = $this->shortenPersistedAccess($import['bearer']);
                    if ($kind === 'historical-asset') {
                        // Test-only negative oracle in the disposable lease:
                        // final rollback alone must not disguise an attempted
                        // historical mutation after real credential expiry.
                        $epoch = $expires->getTimestamp();
                        DB::unprepared("CREATE FUNCTION p5_t1_no_expired_flag() RETURNS trigger LANGUAGE plpgsql AS \$\$ BEGIN
                            IF NEW.is_internal_transfer IS DISTINCT FROM OLD.is_internal_transfer
                                AND extract(epoch from clock_timestamp()) >= {$epoch} THEN
                                RAISE EXCEPTION 'synthetic expired flag mutation';
                            END IF; RETURN NEW; END; \$\$");
                        DB::unprepared('CREATE TRIGGER p5_t1_no_expired_flag BEFORE UPDATE ON transactions
                            FOR EACH ROW EXECUTE FUNCTION p5_t1_no_expired_flag()');
                    } else {
                        // When the receipt gate releases, prove inside the
                        // writer's own transaction that BOTH flags were staged.
                        // A count-only rollback could otherwise pass if matching
                        // was silently bypassed. No production trigger is added.
                        DB::unprepared("CREATE FUNCTION p5_t1_require_pair() RETURNS trigger LANGUAGE plpgsql AS \$\$ BEGIN
                            IF NOT EXISTS (SELECT 1 FROM transactions a JOIN transactions b
                                ON b.id = a.matched_transfer_id AND b.matched_transfer_id = a.id
                                WHERE a.id = TG_ARGV[0]::uuid AND a.user_id = NEW.user_id
                                AND b.user_id = NEW.user_id AND a.is_internal_transfer AND b.is_internal_transfer) THEN
                                RAISE EXCEPTION 'synthetic staged pair missing';
                            END IF; RETURN NEW; END; \$\$");
                        $historyLiteral = DB::connection()->getPdo()->quote($history->id);
                        DB::unprepared('CREATE TRIGGER p5_t1_require_pair BEFORE INSERT ON legacy_transaction_import_receipts
                            FOR EACH ROW EXECUTE FUNCTION p5_t1_require_pair('.$historyLiteral.')');
                    }
                    try {
                        $this->atExpiryGate($kind, $historicalAsset->id, $owner, $import, $expires);
                    } finally {
                        if ($kind === 'historical-asset') {
                            DB::unprepared('DROP TRIGGER p5_t1_no_expired_flag ON transactions');
                            DB::unprepared('DROP FUNCTION p5_t1_no_expired_flag()');
                        } else {
                            DB::unprepared('DROP TRIGGER p5_t1_require_pair ON legacy_transaction_import_receipts');
                            DB::unprepared('DROP FUNCTION p5_t1_require_pair()');
                        }
                    }
                    self::assertSame($before, $this->financialFingerprint());
                    $this->assertDatabaseMissing('legacy_transaction_import_receipts',
                        ['user_id' => $owner->id, 'operation_id' => $import['operation']]);
                    $this->assertDatabaseHas('transactions', ['id' => $history->id,
                        'matched_transfer_id' => null, 'is_internal_transfer' => false]);
                    self::assertNotNull(PersonalAccessToken::findToken($foreign));
                }
            }
        });
    }

    public function test_t2_replay_expiry_at_existing_row_lock_preserves_exact_receipt_and_ledger(): void
    {
        $this->isolated(function (): void {
            foreach ([false, true] as $family) {
                [$owner, $foreign, $asset, $import] = $this->fixture($family);
                [$history] = $this->seedHistoricalPair($owner);
                $writer = $this->start($import);
                $this->ready($writer);
                self::assertSame('created', $this->finish($writer));
                $receipt = $this->readReceipt($owner, $import['operation']);
                self::assertSame(2, $receipt['matched_count']);
                self::assertCount(1, $receipt['ids']);
                $before = $this->financialFingerprint();
                $expires = $this->shortenPersistedAccess($import['bearer']);
                $this->atExpiryGate('replay-row', $receipt['ids'][0], $owner, $import, $expires);
                self::assertSame($before, $this->financialFingerprint());
                self::assertNotNull(PersonalAccessToken::findToken($foreign));

                $fresh = $owner->fresh();
                $bearer = $family
                    ? app(DeviceSessionService::class)->issue($fresh, 'Synthetic replay family')['access_token']
                    : $fresh->createToken('Synthetic replay access', ['*'], now()->addHour())->plainTextToken;
                $fresh->withAccessToken(PersonalAccessToken::findToken($bearer));
                $result = app(\App\Services\TransactionService::class)->importAuthenticatedBatch(
                    $fresh, [\App\Data\Transactions\TransactionData::from($import['row'])],
                    $import['operation'], $bearer);
                self::assertTrue($result['replayed']);
                self::assertSame($receipt['ids'], $result['transactions']->pluck('id')->all());
                self::assertSame($receipt['matched_count'], $result['matched_count']);
                self::assertSame($before, $this->financialFingerprint());
            }
        });
    }

    private function seedHistoricalPair(User $owner): array
    {
        $historicalAsset = Asset::create(['user_id' => $owner->id,
            'name' => 'Synthetic historical account', 'type' => 'LIQUIDITY']);
        $history = \App\Models\Transaction::create(['user_id' => $owner->id,
            'date' => '2048-05-01', 'amount' => 17, 'currency' => 'EUR', 'type' => 'EXPENSE',
            'description' => 'Synthetic historical leg', 'from_asset_id' => $historicalAsset->id]);
        $this->assertDatabaseHas('transactions', ['id' => $history->id,
            'matched_transfer_id' => null, 'is_internal_transfer' => false]);
        // Use the existing canonical journal fixture pattern, not a second
        // posting authority. This unrelated account must survive every case.
        $canonical = Asset::create(['user_id' => $owner->id,
            'name' => 'Synthetic unrelated ledger account', 'type' => 'LIQUIDITY', 'balance' => '77.31']);
        $journal = app(\App\Services\Accounting\LedgerJournal::class);
        $journal->post($owner, new \App\Data\Accounting\ManualLedgerCommand(
            'open', \App\Enums\LedgerOperation::Opening, $canonical->id,
            new \App\Data\Reconciliation\MinorAmount(83, 'EUR', 2), '2025-02-01', null, null));
        self::assertSame(83, $journal->balance($owner, $canonical->id)->minor);
        return [$history, $historicalAsset];
    }

    private function canonicalFingerprint(): array
    {
        return $this->fingerprint(['assets', 'ledger_accounts', 'ledger_postings',
            'ledger_posting_sources', 'salary_receipt_decisions', 'salary_receipt_allocations',
            'salary_receipt_active', 'p2_active_movement_reservations']);
    }

    private function financialFingerprint(): array
    {
        return $this->canonicalFingerprint() + $this->fingerprint([
            'transactions', 'legacy_transaction_import_receipts']);
    }

    private function fingerprint(array $tables): array
    {
        $result = [];
        foreach ($tables as $table) {
            // Fixed test-only table inventory. Full row values, not counts;
            // includes timestamps, historical links and encrypted receipts.
            $result[$table] = DB::table($table.' as t')
                ->selectRaw('to_jsonb(t)::text AS witness')->orderBy('witness')
                ->get()->pluck('witness')->all();
        }
        return $result;
    }

    private function readReceipt(User $owner, string $operation): array
    {
        $encrypted = DB::table('legacy_transaction_import_receipts')
            ->where('user_id', $owner->id)->where('operation_id', $operation)->value('encrypted_receipt');
        self::assertIsString($encrypted);
        return json_decode(\Illuminate\Support\Facades\Crypt::decryptString($encrypted),
            true, 512, JSON_THROW_ON_ERROR);
    }

    private function shortenPersistedAccess(string $bearer): \DateTimeInterface
    {
        // Set a future deadline before starting the independent worker.
        // This is a synthetic fixture adjustment, not a live revocation or a mocked clock.
        $token = PersonalAccessToken::findToken($bearer);
        self::assertNotNull($token);
        $expires = now()->addSeconds(15)->startOfSecond();
        self::assertSame(1, DB::table('personal_access_tokens')->where('id', $token->id)
            ->update(['expires_at' => $expires]));
        self::assertSame($expires->getTimestamp(), $token->fresh()->expires_at->getTimestamp());
        return $expires;
    }

    private function atExpiryGate(string $kind, string $id, User $owner, array $import,
        \DateTimeInterface $expires): void
    {
        $name = 'p5_historical_expiry_gate';
        config(['database.connections.'.$name => config('database.connections.pgsql')]);
        $gate = DB::connection($name);
        try {
            self::assertSame(SyntheticPostgresDatabase::current(),
                $gate->selectOne('SELECT current_database() AS name')->name);
            self::assertSame('public', $gate->selectOne('SELECT current_schema() AS name')->name);
            $pdo = $gate->getPdo();
            $gatePid = (int) $gate->selectOne('SELECT pg_backend_pid() AS pid')->pid;
            $gate->beginTransaction();
            if ($kind === 'receipt') {
                $gate->statement('LOCK TABLE legacy_transaction_import_receipts IN SHARE MODE');
            } else {
                self::assertNotNull($gate->table($kind === 'historical-asset' ? 'assets' : 'transactions')
                    ->where('id', $id)->lockForUpdate()->first());
            }
            $worker = $this->start($import);
            $pid = $this->ready($worker);
            self::assertNotSame($gatePid, $pid);
            $this->blockedBy($pid, $gatePid);
            if ($kind === 'receipt') {
                $waiting = DB::selectOne("SELECT EXISTS (SELECT 1 FROM pg_locks WHERE pid = ?
                    AND relation = 'legacy_transaction_import_receipts'::regclass
                    AND mode = 'RowExclusiveLock' AND NOT granted) AS waiting", [$pid])->waiting;
                self::assertContains($waiting, [true, 1, '1', 't']);
            }
            // Independently witness the worker retains the owner lock. The
            // gate's savepoint contains the expected NOWAIT error only.
            try {
                $gate->transaction(fn () => $gate->table('users')->where('id', $owner->id)
                    ->lock('FOR UPDATE NOWAIT')->first());
                self::fail('Worker did not retain the canonical owner lock.');
            } catch (\Illuminate\Database\QueryException $error) {
                self::assertSame('55P03', (string) $error->getCode());
            }
            self::assertTrue(now()->lt($expires));
            $this->awaitPersistedExpiry($expires);
            self::assertSame($pdo, $gate->getPdo());
            self::assertSame($gatePid, (int) $gate->selectOne('SELECT pg_backend_pid() AS pid')->pid);
            $gate->commit();
            self::assertSame('denied', $this->finish($worker));
            self::assertSame($pdo, $gate->getPdo());
            self::assertSame($gatePid, (int) $gate->selectOne('SELECT pg_backend_pid() AS pid')->pid);
            self::assertFalse($pdo->inTransaction());
            self::assertSame(SyntheticPostgresDatabase::current(),
                $gate->selectOne('SELECT current_database() AS name')->name);
        } finally {
            if ($gate->transactionLevel() > 0) {
                $gate->rollBack();
            }
            DB::purge($name);
            config(['database.connections.'.$name => null]);
        }
    }

    public function test_committed_queue_is_consumed_by_independent_real_worker_with_same_synthetic_key(): void
    {
        $this->isolated(function (): void {
            SyntheticPostgresDatabase::requireCleanupConfirmation();
            config(['app.url' => 'https://recovery.example.test', 'mail.default' => 'array',
                'mail.from.address' => 'sender@example.test', 'mail.from.name' => 'Synthetic']);
            $owner = User::factory()->create(['email' => 'worker@example.test']);
            $key = config('app.key');
            self::assertTrue(is_string($key) && $key !== '');
            $challenge = bin2hex(random_bytes(16));
            $witness = hash_hmac('sha256', $challenge, $key);
            $this->postJson('/api/v1/auth/forgot-password', ['email' => $owner->email])->assertOk();
            $this->assertDatabaseCount('jobs', 1);
            $this->assertDatabaseCount('password_reset_tokens', 0);
            $payload = DB::table('jobs')->value('payload');
            self::assertTrue(is_string($payload) && !str_contains($payload, $owner->email));
            $worker = $this->start(['mode' => 'mail', 'owner' => $owner->id,
                'challenge' => $challenge, 'key_witness' => $witness]);
            $pid = $this->ready($worker);
            self::assertNotSame((int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid, $pid);
            self::assertSame('mail-delivered', $this->finish($worker));
            $this->assertDatabaseCount('jobs', 0);
            $this->assertDatabaseCount('failed_jobs', 0);
            $this->assertDatabaseHas('password_reset_tokens', ['email' => $owner->email]);
            DB::selectOne('SELECT pg_stat_clear_snapshot()');
            self::assertSame(0, (int) DB::selectOne(
                'SELECT count(*) AS n FROM pg_stat_activity WHERE pid = ?', [$pid])->n);
            SyntheticPostgresDatabase::confirmCleanup();
        });
    }

    public function test_worker_waiting_for_owner_lock_cannot_issue_after_queue_deadline(): void
    {
        $this->isolated(function (): void {
            SyntheticPostgresDatabase::requireCleanupConfirmation();
            config(['app.url' => 'https://recovery.example.test', 'mail.default' => 'array',
                'mail.from.address' => 'sender@example.test', 'mail.from.name' => 'Synthetic']);
            $owner = User::factory()->create(['email' => 'late-worker@example.test']);
            $epoch = static fn (): int => (int) DB::selectOne(
                'SELECT floor(extract(epoch from clock_timestamp()))::bigint AS epoch')->epoch;
            // Deliberately aged synthetic job; wait across its actual DB-clock
            // expiry after the worker enters the owner's row lock.
            $requestedAt = $epoch() - 50;
            \Illuminate\Support\Facades\Queue::connection('database')->push(
                new \App\Jobs\DeliverPasswordRecovery($owner->email, $requestedAt));
            $key = config('app.key');
            self::assertTrue(is_string($key) && $key !== '');
            $challenge = bin2hex(random_bytes(16));
            $parentPid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
            DB::beginTransaction();
            try {
                User::query()->whereKey($owner->id)->lockForUpdate()->firstOrFail();
                $worker = $this->start(['mode' => 'mail-expired', 'owner' => $owner->id,
                    'challenge' => $challenge, 'key_witness' => hash_hmac('sha256', $challenge, $key)]);
                $pid = $this->ready($worker);
                self::assertNotSame($parentPid, $pid);
                $this->blockedBy($pid, $parentPid);
                self::assertLessThan($requestedAt + 60, $epoch());
                $deadline = hrtime(true) + 15_000_000_000;
                while ($epoch() < $requestedAt + 60 && hrtime(true) < $deadline) {
                    usleep(20_000);
                }
                self::assertGreaterThanOrEqual($requestedAt + 60, $epoch());
                DB::commit();
            } finally {
                if (DB::transactionLevel() > 0) {
                    DB::rollBack();
                }
            }
            self::assertSame('mail-expired', $this->finish($worker));
            $this->assertDatabaseCount('jobs', 0);
            $this->assertDatabaseCount('failed_jobs', 0);
            $this->assertDatabaseCount('password_reset_tokens', 0);
            SyntheticPostgresDatabase::confirmCleanup();
        });
    }

    public function test_retained_import_denies_divergent_application_clock_for_both_credentials(): void
    {
        $this->isolated(function (): void {
            foreach ([false, true] as $family) {
                [$owner, $foreign, $asset, $import] = $this->fixture($family);
                $owner->withAccessToken(PersonalAccessToken::findToken($import['bearer']));
                $before = $this->financialFingerprint();
                \Carbon\CarbonImmutable::setTestNow(\Carbon\CarbonImmutable::now()->addSeconds(20));
                try {
                    app(\App\Services\TransactionService::class)->importAuthenticatedBatch(
                        $owner, [\App\Data\Transactions\TransactionData::from($import['row'])],
                        $import['operation'], $import['bearer']);
                    self::fail('Divergent clock admitted a retained financial command.');
                } catch (\Illuminate\Auth\AuthenticationException) {
                    self::assertSame($before, $this->financialFingerprint());
                } finally {
                    \Carbon\CarbonImmutable::setTestNow();
                }
                self::assertNotNull(PersonalAccessToken::findToken($foreign));
            }
        });
    }

    public function test_shared_rate_lock_timeout_fails_closed_before_queue_or_broker(): void
    {
        $this->isolated(function (): void {
            config(['app.url' => 'https://recovery.example.test', 'mail.default' => 'array',
                'mail.from.address' => 'sender@example.test']);
            DB::table('password_recovery_rate_buckets')->insert([
                'bucket' => 'global', 'attempts' => 0, 'expires_at' => 0,
            ]);
            $name = 'p5_recovery_rate_gate';
            config(['database.connections.'.$name => config('database.connections.pgsql')]);
            $gate = DB::connection($name);
            try {
                self::assertSame(SyntheticPostgresDatabase::current(),
                    $gate->selectOne('SELECT current_database() AS name')->name);
                self::assertNotSame((int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid,
                    (int) $gate->selectOne('SELECT pg_backend_pid() AS pid')->pid);
                $gate->beginTransaction();
                $gate->table('password_recovery_rate_buckets')->where('bucket', 'global')->lockForUpdate()->first();
                $this->postJson('/api/v1/auth/forgot-password', ['email' => 'limited@example.test'])
                    ->assertStatus(500)->assertJsonPath('errors.code', 'AUTH_UNAVAILABLE');
                $this->assertDatabaseCount('jobs', 0);
                $this->assertDatabaseCount('password_reset_tokens', 0);
                self::assertSame(0, (int) DB::table('password_recovery_rate_buckets')
                    ->where('bucket', 'global')->value('attempts'));
                $gate->commit();
                $this->postJson('/api/v1/auth/forgot-password', ['email' => 'limited@example.test'])->assertOk();
                $this->assertDatabaseCount('jobs', 1);
                self::assertSame(1, (int) DB::table('password_recovery_rate_buckets')
                    ->where('bucket', 'global')->value('attempts'));
            } finally {
                if ($gate->transactionLevel() > 0) {
                    $gate->rollBack();
                }
                DB::purge($name);
                config(['database.connections.'.$name => null]);
            }
        });
    }

    private function familyInvalidationFixture(): array
    {
        [$owner, $foreign, $asset, $import] = $this->fixture(false);
        $family = app(DeviceSessionService::class)->issue($owner, 'Synthetic invalidation family');
        $import['bearer'] = $family['access_token'];
        return [$owner, $foreign, $asset, $import, $family];
    }

    private function invalidateFamily(User $owner, array $family, string $kind): ?array
    {
        $service = app(\App\Services\Auth\DeviceSessionAuthentication::class);
        $bearer = $kind === 'rotate' ? $family['refresh_token'] : $family['access_token'];
        $token = PersonalAccessToken::findToken($bearer);
        self::assertNotNull($token);
        $owner->withAccessToken($token);
        if ($kind === 'rotate') {
            return $service->refresh($owner, $bearer);
        }
        $service->revoke($owner, $bearer);
        return null;
    }

    private function runImportWitness(array $import, string $expected): void
    {
        $worker = $this->start($import);
        $this->ready($worker);
        self::assertSame($expected, $this->finish($worker));
    }

    public function test_rotation_and_revocation_winning_owner_lock_deny_preloaded_fresh_import_and_replay(): void
    {
        $this->isolated(function (): void {
            foreach (['rotate', 'revoke'] as $kind) {
                foreach ([false, true] as $replay) {
                    [$owner, $foreign, $asset, $import, $family] = $this->familyInvalidationFixture();
                    if ($replay) {
                        $this->runImportWitness($import, 'created');
                    }
                    $before = $this->financialFingerprint();
                    $receipt = $replay ? $this->readReceipt($owner, $import['operation']) : null;
                    $parentPid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
                    DB::beginTransaction();
                    try {
                        User::query()->whereKey($owner->id)->lockForUpdate()->firstOrFail();
                        $writer = $this->start($import);
                        $pid = $this->ready($writer);
                        self::assertNotSame($parentPid, $pid);
                        $this->blockedBy($pid, $parentPid);
                        $replacement = $this->invalidateFamily($owner, $family, $kind);
                        DB::commit();
                    } finally {
                        if (DB::transactionLevel() > 0) {
                            DB::rollBack();
                        }
                    }
                    self::assertSame('denied', $this->finish($writer));
                    self::assertNull(PersonalAccessToken::findToken($family['access_token']));
                    self::assertNull(PersonalAccessToken::findToken($family['refresh_token']));
                    self::assertNotNull(PersonalAccessToken::findToken($foreign));
                    self::assertSame($before, $this->financialFingerprint());

                    if ($kind === 'rotate') {
                        self::assertSame($family['session_id'], $replacement['session_id']);
                        self::assertSame(2, $replacement['generation']);
                    } else {
                        self::assertNotNull(DB::table('device_sessions')->where('id', $family['session_id'])->value('revoked_at'));
                        $replacement = app(DeviceSessionService::class)->issue($owner->fresh(), 'Synthetic replacement');
                    }
                    $import['bearer'] = $replacement['access_token'];
                    if (!$replay) {
                        $this->runImportWitness($import, 'created');
                        $before = $this->financialFingerprint();
                        $receipt = $this->readReceipt($owner, $import['operation']);
                    }
                    $this->runImportWitness($import + ['expected_receipt' => $receipt], 'replayed');
                    self::assertSame($receipt, $this->readReceipt($owner, $import['operation']));
                    self::assertSame($before, $this->financialFingerprint());
                }
            }
        });
    }

    public function test_import_winning_owner_lock_commits_once_before_rotation_or_revocation(): void
    {
        $this->isolated(function (): void {
            foreach (['rotate', 'revoke'] as $kind) {
                [$owner, $foreign, $asset, $import, $family] = $this->familyInvalidationFixture();
                $beforeRows = DB::table('transactions')->count();
                $beforeReceipts = DB::table('legacy_transaction_import_receipts')->count();
                $this->withAssetGate($asset, function (int $gatePid, $release) use ($owner, $import, $family, $kind): void {
                    $writer = $this->start($import);
                    $writerPid = $this->ready($writer);
                    $this->blockedBy($writerPid, $gatePid);
                    $invalidator = $this->start(['mode' => $kind, 'owner' => $owner->id,
                        'bearer' => $kind === 'rotate' ? $family['refresh_token'] : $family['access_token']]);
                    $invalidatorPid = $this->ready($invalidator);
                    self::assertNotSame($writerPid, $invalidatorPid);
                    $this->blockedBy($invalidatorPid, $writerPid);
                    $release();
                    self::assertSame('created', $this->finish($writer));
                    self::assertSame($kind === 'rotate' ? 'rotated' : 'revoked', $this->finish($invalidator));
                });
                self::assertNull(PersonalAccessToken::findToken($family['access_token']));
                self::assertNull(PersonalAccessToken::findToken($family['refresh_token']));
                self::assertNotNull(PersonalAccessToken::findToken($foreign));
                $state = DB::table('device_sessions')->where('id', $family['session_id'])->first();
                if ($kind === 'rotate') {
                    self::assertSame(2, (int) $state->generation);
                    self::assertNull($state->revoked_at);
                } else {
                    self::assertNotNull($state->revoked_at);
                }
                $this->assertFinancialCounts($beforeRows + 1, $beforeReceipts + 1);
                $before = $this->financialFingerprint();
                $receipt = $this->readReceipt($owner, $import['operation']);
                // Never export the rotation worker's new bearer; issue an
                // independent valid test family for the reverse-order replay.
                $replacement = app(DeviceSessionService::class)->issue($owner->fresh(), 'Synthetic replay family');
                $import['bearer'] = $replacement['access_token'];
                $this->runImportWitness($import + ['expected_receipt' => $receipt], 'replayed');
                self::assertSame($receipt, $this->readReceipt($owner, $import['operation']));
                self::assertSame($before, $this->financialFingerprint());
            }
        });
    }

    private function awaitPersistedExpiry(\DateTimeInterface $expires): void
    {
        $epoch = static fn (): int => (int) DB::selectOne(
            'SELECT floor(extract(epoch from clock_timestamp()))::bigint AS epoch')->epoch;
        $deadline = $expires->getTimestamp();
        self::assertLessThan($deadline, $epoch(), 'Database clock must not have expired at the observed lock gate.');
        $limit = hrtime(true) + 22_000_000_000;
        while ($epoch() < $deadline + 1 && hrtime(true) < $limit) {
            usleep(20_000);
        }
        self::assertGreaterThanOrEqual($deadline + 1, $epoch());
        self::assertTrue(now()->gte($expires));
    }

    private function withAssetGate(Asset $asset, \Closure $scenario): void
    {
        $name = 'p5_recovery_asset_gate';
        config(['database.connections.'.$name => config('database.connections.pgsql')]);
        $gate = DB::connection($name);
        try {
            self::assertSame(SyntheticPostgresDatabase::current(),
                $gate->selectOne('SELECT current_database() AS name')->name);
            $pid = (int) $gate->selectOne('SELECT pg_backend_pid() AS pid')->pid;
            self::assertNotSame((int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid, $pid);
            $gate->beginTransaction();
            $gate->table('assets')->where('id', $asset->id)->lockForUpdate()->first();
            $scenario($pid, static function () use ($gate): void {
                $gate->commit();
            });
        } finally {
            if ($gate->transactionLevel() > 0) {
                $gate->rollBack();
            }
            DB::purge($name);
            config(['database.connections.'.$name => null]);
        }
    }
}
