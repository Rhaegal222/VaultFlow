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
        self::assertSame(1, preg_match('/^READY [0-9]+\n(admitted|limited|created|replayed|recovered|denied|browser-denied)\n$/D',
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
