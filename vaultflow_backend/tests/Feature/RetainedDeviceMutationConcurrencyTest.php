<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\DeviceSessionService;
use App\Services\Auth\RetainedDeviceMutationAuthorization;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Passwords\PasswordBrokerManager;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\PersonalAccessToken;
use LogicException;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class RetainedDeviceMutationConcurrencyTest extends TestCase
{
    public function test_retained_locks_and_ordered_session_transitions(): void
    {
        self::assertTrue(app()->environment('testing'));
        self::assertSame('pgsql', config('database.default'));
        self::assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $schema = 'p5_alert_race_'.bin2hex(random_bytes(8));
        $workers = [];
        $previousSession = config('session');
        config(['database.connections.p5_retained_observer' => config('database.connections.pgsql')]);
        $created = false;
        try {
            $observer = DB::connection('p5_retained_observer');
            $observer->statement("SET statement_timeout = '2s'");
            $observer->statement("SET lock_timeout = '1s'");
            self::assertSame('2s', $observer->selectOne('SHOW statement_timeout')->statement_timeout);
            self::assertSame('1s', $observer->selectOne('SHOW lock_timeout')->lock_timeout);
            self::assertSame('vaultflow_test', $observer->selectOne('SELECT current_database() AS name')->name);
            $observer->statement('CREATE SCHEMA "'.$schema.'"');
            $created = true;
            $configuration = array_replace(config('database.connections.pgsql'), ['search_path' => $schema]);
            config(['database.connections.p5_retained_test' => $configuration,
                'database.connections.p5_retained_probe' => $configuration]);
            DB::setDefaultConnection('p5_retained_test');
            foreach (['p5_retained_test', 'p5_retained_probe'] as $name) {
                DB::connection($name)->statement("SET statement_timeout = '20s'");
                DB::connection($name)->statement("SET lock_timeout = '12s'");
            }
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            self::assertSame($schema, DB::connection('p5_retained_probe')->selectOne('SELECT current_schema() AS name')->name);
            self::assertNotSame((int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid,
                (int) DB::connection('p5_retained_probe')->selectOne('SELECT pg_backend_pid() AS pid')->pid);
            foreach ([
                '0001_01_01_000000_create_users_table.php',
                '2025_12_28_133219_create_personal_access_tokens_table.php',
                '2026_11_30_010000_create_device_sessions.php',
                '2026_11_30_010100_bind_device_credential_integrity.php',
                '2026_11_30_010200_guard_device_session_transitions.php',
                '2026_11_30_010300_create_device_credential_consumptions.php',
            ] as $file) {
                (require database_path('migrations/'.$file))->up();
            }
            DB::statement('ALTER TABLE users ADD COLUMN two_factor_enabled boolean NOT NULL DEFAULT false');
            config(['session.driver' => 'database', 'session.connection' => null, 'session.table' => 'sessions']);

            $guard = app(RetainedDeviceMutationAuthorization::class);
            [$other, $otherPair] = $this->owner('other');
            [$owner, $pair] = $this->owner('boundary');
            $this->rejectBoundary(fn () => $guard->authorize($owner, $pair['access_token']));
            $this->rejectBoundary(fn () => DB::transaction(
                fn () => DB::transaction(fn () => $guard->authorize($owner, $pair['access_token']), 1), 1));
            self::assertSame(0, DB::transactionLevel());
            self::assertFalse(DB::connection()->getPdo()->inTransaction());
            $this->rejectBoundary(fn () => DB::transaction(function () use ($guard, $owner, $pair): void {
                DB::statement('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
                $guard->authorize($owner, $pair['access_token']);
            }));
            $this->rejectBoundary(fn () => DB::transaction(fn () => $guard->authorize(
                (clone $owner)->setConnection('p5_retained_probe'), $pair['access_token'])));

            // Probe each row separately, not merely the common owner mutex.
            // NOWAIT on the peer proves the owner/family/token lock remains held.
            DB::transaction(function () use ($guard, $owner, $pair, $other, $otherPair): void {
                $context = $guard->authorize($owner, $pair['access_token']);
                foreach ([
                    ['users', $owner->id, $other->id],
                    ['device_sessions', $pair['session_id'], $otherPair['session_id']],
                    ['personal_access_tokens', $context->credentialId, PersonalAccessToken::findToken($otherPair['access_token'])->id],
                ] as [$table, $id, $otherId]) {
                    $this->assertRowHeld($table, $id, $otherId);
                }
                self::assertEquals($context, $guard->authorize($owner, $pair['access_token']));
            });
            $probe = DB::connection('p5_retained_probe');
            foreach ([
                ['users', $owner->id],
                ['device_sessions', $pair['session_id']],
                ['personal_access_tokens', PersonalAccessToken::findToken($pair['access_token'])->id],
            ] as [$table, $id]) {
                self::assertNotNull($probe->selectOne('SELECT id FROM '.$table.' WHERE id = ? FOR NO KEY UPDATE NOWAIT', [$id]));
            }

            // Both orders: authorization first retains the lock until commit;
            // session mutation first denies the previously authenticated bearer.
            foreach (['revoke', 'rotate', 'recover'] as $command) {
                [$owner, $pair] = $this->owner('first-'.$command);
                $proof = $command === 'recover' ? $this->recoveryProof($owner) : null;
                DB::transaction(function () use ($guard, $owner, $pair, $schema, $command, $proof, &$workers, &$worker): void {
                    $context = $guard->authorize($owner, $pair['access_token']);
                    [$worker, $pid] = $this->start($schema, $owner, $pair, $command, $workers, null, $proof);
                    $this->assertBlockedByParent($pid);
                    self::assertEquals($context, $guard->authorize($owner, $pair['access_token']));
                });
                $this->finish($worker, $command);
                $this->rejectBearer($owner, $pair['access_token']);

                [$owner, $pair] = $this->owner('reverse-'.$command);
                $proof = $command === 'recover' ? $this->recoveryProof($owner) : null;
                DB::transaction(function () use ($owner, $pair, $schema, $command, $proof, &$workers, &$worker): void {
                    $this->mutateSession($owner, $pair, $command, $proof);
                    [$worker, $pid] = $this->start($schema, $owner, $pair, 'authorize', $workers);
                    $this->assertBlockedByParent($pid);
                });
                $this->finish($worker, 'auth-denied');
                self::assertSame('access', DB::transaction(fn () => $guard->authorize($other, $otherPair['access_token']))->role);
            }

            // Rollback must not leave a revoked authorization or consumed proof.
            [$owner, $pair] = $this->owner('rollback-recovery');
            $proof = $this->recoveryProof($owner);
            DB::beginTransaction();
            try {
                $this->mutateSession($owner, $pair, 'recover', $proof);
                [$worker, $pid] = $this->start($schema, $owner, $pair, 'authorize', $workers);
                $this->assertBlockedByParent($pid);
            } finally {
                DB::rollBack();
            }
            $this->finish($worker, 'authorized');
            self::assertTrue(DB::table('password_reset_tokens')->where('email', $owner->email)->exists());
            self::assertSame(0, DB::table('device_credential_consumptions')->where('session_id', $pair['session_id'])->count());

            // Token expiry is changed while a worker has the old bearer model.
            // No wall-clock sleeps or frozen clocks across process boundaries.
            [$owner, $pair] = $this->owner('expiry');
            DB::transaction(function () use ($owner, $pair, $schema, &$workers, &$worker): void {
                User::query()->whereKey($owner->id)->lockForUpdate()->firstOrFail();
                DB::table('personal_access_tokens')->where('id', PersonalAccessToken::findToken($pair['access_token'])->id)
                    ->update(['expires_at' => now()->subMinute()]);
                [$worker, $pid] = $this->start($schema, $owner, $pair, 'authorize', $workers);
                $this->assertBlockedByParent($pid);
            });
            $this->finish($worker, 'auth-denied');

            // A separate synthetic table models only the waiting and rollback
            // boundaries, not an actual financial account or journal receipt.
            DB::statement('CREATE TABLE p5_guard_expiry_probe (owner_id bigint NOT NULL, phase text NOT NULL, marker integer NOT NULL DEFAULT 0, PRIMARY KEY (owner_id, phase))');
            foreach (['control', 'account', 'final'] as $phase) {
                $this->assertNaturalExpiryAtPeerGate($schema, $phase, $workers);
            }
            $this->assertUnrelatedOwnerProgress($schema, $workers);
            $this->assertRetryableSqlstateAbortsExactlyOnce();
            $this->assertExplicitRetryRejectsObsoleteCredential();
            $this->assertSchemaRetainedOnUnsafeCleanup($schema);
            $this->assertPreReadyWorkerFailures($schema, $workers);
        } finally {
            // Stop even workers that never emitted READY. Startup application
            // tags allow the independent observer to detect those sessions too.
            // Never terminate arbitrary database processes or drop a schema
            // while a tagged worker connection still exists.
            try {
                $stopped = true;
                foreach ($workers as $worker) {
                    try {
                        $worker->stop(1);
                    } catch (\Throwable) {
                        $stopped = false;
                    }
                }
                foreach ($workers as $worker) {
                    $stopped = ! $worker->isRunning() && $stopped;
                }
                self::assertTrue($stopped, 'Not all synthetic workers stopped.');
                $verified = false;
                if ($created) {
                    foreach ($workers as $worker) {
                        if (preg_match('/^READY=([0-9]+)$/m', $worker->getOutput(), $ready) === 1) {
                            $this->assertWorkerConnectionsGone($schema, (int) $ready[1]);
                        }
                    }
                    $this->assertWorkerConnectionsGone($schema);
                    $verified = true;
                }
            } finally {
                config(['session' => $previousSession]);
                DB::setDefaultConnection('pgsql');
                DB::purge('p5_retained_probe');
                DB::purge('p5_retained_test');
                if (! ($verified ?? false)) {
                    DB::purge('p5_retained_observer');
                }
            }
            if ($created) {
                try {
                    $this->dropSyntheticSchema($schema);
                } finally {
                    DB::purge('p5_retained_observer');
                }
            }
        }
    }

    private function assertNaturalExpiryAtPeerGate(string $schema, string $phase, array &$workers): void
    {
        [$owner, $pair] = $this->owner('natural-'.$phase);
        $tokenId = PersonalAccessToken::findToken($pair['access_token'])->id;
        foreach (['account', 'staged', 'final'] as $row) {
            DB::table('p5_guard_expiry_probe')->insert(['owner_id' => $owner->id, 'phase' => $row]);
        }

        // Set the synthetic deadline ONCE before the worker starts. It must
        // pass the first real guard while valid, then expire naturally, without
        // modifying the expiry field, freezing time or revoking the credential.
        if ($phase !== 'control') {
            DB::update("UPDATE personal_access_tokens SET expires_at = clock_timestamp() + interval '8 seconds' WHERE id = ?", [$tokenId]);
        }
        $storedExpiry = DB::table('personal_access_tokens')->where('id', $tokenId)->value('expires_at');
        $gate = $phase === 'final' ? 'final' : 'account';
        DB::transaction(function () use ($schema, $phase, &$workers, $owner, $pair, $tokenId, $storedExpiry, $gate, &$worker): void {
            self::assertNotNull(DB::table('p5_guard_expiry_probe')->where('owner_id', $owner->id)
                ->where('phase', $gate)->lockForUpdate()->first());
            [$worker, $pid] = $this->start($schema, $owner, $pair, 'natural-expiry', $workers);
            $this->assertBlockedByParent($pid);
            // The worker can only reach the peer row after successful initial
            // authorization; the final-gate case also staged a write.
            self::assertSame(1, substr_count($worker->getOutput(), "AUTHORIZED\n"));
            self::assertSame($phase === 'final' ? 1 : 0, substr_count($worker->getOutput(), "STAGED\n"));
            self::assertSame($phase === 'final' ? 3 : 2, substr_count($worker->getOutput(), "BOUNDARY_OK\n"));
            self::assertSame(0, substr_count($worker->getOutput(), "OUTER_CLEAN\n"));
            self::assertSame(0, DB::table('p5_guard_expiry_probe')->where('owner_id', $owner->id)
                ->where('phase', 'staged')->value('marker'));
            self::assertFalse((bool) DB::selectOne(
                'SELECT clock_timestamp() >= expires_at AS expired FROM personal_access_tokens WHERE id = ?', [$tokenId])->expired);
            if ($phase !== 'control') {
                $deadline = hrtime(true) + 10_000_000_000;
                do {
                    $expired = (bool) DB::selectOne("SELECT clock_timestamp() >= expires_at + interval '500 milliseconds' AS expired FROM personal_access_tokens WHERE id = ?", [$tokenId])->expired;
                    if ($expired) {
                        break;
                    }
                    usleep(20_000);
                } while (hrtime(true) < $deadline);
                self::assertTrue($expired, 'Predeclared synthetic deadline must actually elapse.');
                $this->assertBlockedByParent($pid);
                self::assertSame($storedExpiry, DB::table('personal_access_tokens')->where('id', $tokenId)->value('expires_at'));
            }
        }, 1);

        $this->finish($worker, $phase === 'control' ? 'authorized' : 'auth-denied');
        $this->assertBoundaryWitness($worker, match ($phase) {
            'control' => 4,
            'account' => 2,
            'final' => 3,
        });
        self::assertSame(1, substr_count($worker->getOutput(), "AUTHORIZED\n"));
        self::assertSame($phase === 'account' ? 0 : 1, substr_count($worker->getOutput(), "STAGED\n"));
        self::assertSame($phase === 'control' ? 1 : 0, DB::table('p5_guard_expiry_probe')
            ->where('owner_id', $owner->id)->where('phase', 'staged')->value('marker'));
        self::assertSame($storedExpiry, DB::table('personal_access_tokens')->where('id', $tokenId)->value('expires_at'));
        self::assertNull(DB::table('device_sessions')->where('id', $pair['session_id'])->value('revoked_at'));
        self::assertSame(2, DB::table('device_session_credentials')->where('session_id', $pair['session_id'])->count());
    }

    private function assertUnrelatedOwnerProgress(string $schema, array &$workers): void
    {
        [$blockedOwner, $blockedPair] = $this->owner('independent-blocked');
        [$freeOwner, $freePair] = $this->owner('independent-free');
        foreach ([$blockedOwner, $freeOwner] as $owner) {
            foreach (['account', 'staged', 'final'] as $row) {
                DB::table('p5_guard_expiry_probe')->insert(['owner_id' => $owner->id, 'phase' => $row]);
            }
        }
        // Both workers have valid credentials throughout. The parent holds
        // only the first owner's synthetic account row, never the owner lock.
        // The second worker must complete and commit BEFORE the parent releases.
        $peer = DB::connection('p5_retained_probe');
        DB::transaction(function () use ($schema, &$workers, $blockedOwner, $blockedPair, $freeOwner, $freePair, $peer, &$blockedWorker): void {
            self::assertNotNull(DB::table('p5_guard_expiry_probe')->where('owner_id', $blockedOwner->id)
                ->where('phase', 'account')->lockForUpdate()->first());
            [$blockedWorker, $blockedPid] = $this->start($schema, $blockedOwner, $blockedPair, 'natural-expiry', $workers);
            $this->assertBlockedByParent($blockedPid);
            self::assertSame(1, substr_count($blockedWorker->getOutput(), "AUTHORIZED\n"));
            self::assertSame(0, substr_count($blockedWorker->getOutput(), "STAGED\n"));
            [$freeWorker, $freePid] = $this->start($schema, $freeOwner, $freePair, 'natural-expiry', $workers);
            self::assertNotSame($blockedPid, $freePid);
            self::assertNotSame((int) $peer->selectOne('SELECT pg_backend_pid() AS pid')->pid, $freePid);
            $this->finish($freeWorker, 'authorized');
            $this->assertBoundaryWitness($freeWorker, 4);
            self::assertSame(1, substr_count($freeWorker->getOutput(), "STAGED\n"));
            // An independent autocommit connection observes the committed free
            // owner's marker while the blocked worker remains actually waiting.
            self::assertSame(1, $peer->table('p5_guard_expiry_probe')->where('owner_id', $freeOwner->id)
                ->where('phase', 'staged')->value('marker'));
            self::assertSame(0, $peer->table('p5_guard_expiry_probe')->where('owner_id', $blockedOwner->id)
                ->where('phase', 'staged')->value('marker'));
            $this->assertBlockedByParent($blockedPid);
            self::assertTrue($blockedWorker->isRunning());
        }, 1);
        $this->finish($blockedWorker, 'authorized');
        $this->assertBoundaryWitness($blockedWorker, 4);
        foreach ([$blockedOwner, $freeOwner] as $owner) {
            self::assertSame(1, $peer->table('p5_guard_expiry_probe')->where('owner_id', $owner->id)
                ->where('phase', 'staged')->value('marker'));
        }
        self::assertSame(0, DB::transactionLevel());
        self::assertFalse(DB::connection()->getPdo()->inTransaction());
    }

    private function assertRetryableSqlstateAbortsExactlyOnce(): void
    {
        // Real server-side SQLSTATE injection, not a naturally occurring
        // serialization anomaly/deadlock or a mocked Laravel exception.
        // nextval survives rollback, so a hidden callback replay is observable.
        DB::statement('CREATE SEQUENCE p5_guard_attempt_probe START WITH 1');
        $peer = DB::connection('p5_retained_probe');
        self::assertSame(0, $peer->transactionLevel());
        self::assertFalse($peer->getPdo()->inTransaction());
        $guard = app(RetainedDeviceMutationAuthorization::class);
        $faults = $this->retryFaults();
        foreach ($faults as $state => $sql) {
            [$owner, $pair] = $this->owner('retry-'.strtolower((string) $state));
            DB::table('p5_guard_expiry_probe')->insert(['owner_id' => $owner->id, 'phase' => 'staged']);
            $marker = fn () => $peer->table('p5_guard_expiry_probe')
                ->where('owner_id', $owner->id)->where('phase', 'staged')->value('marker');
            $sequence = fn () => (int) $peer->selectOne('SELECT last_value FROM p5_guard_attempt_probe')->last_value;
            $baseline = (int) DB::selectOne("SELECT nextval('p5_guard_attempt_probe') AS n")->n;
            $attempts = 0;
            $returned = false;
            self::assertSame(0, DB::transactionLevel());
            try {
                DB::transaction(function () use ($owner, $pair, $guard, $sql, &$attempts): void {
                    $attempts++;
                    DB::selectOne("SELECT nextval('p5_guard_attempt_probe') AS n");
                    $initial = $guard->authorize($owner, $pair['access_token']);
                    self::assertSame('access', $initial->role);
                    self::assertSame(1, DB::table('p5_guard_expiry_probe')->where('owner_id', $owner->id)
                        ->where('phase', 'staged')->update(['marker' => 1]));
                    self::assertEquals($initial, $guard->authorize($owner, $pair['access_token']));
                    DB::unprepared($sql);
                }, 1);
                $returned = true;
            } catch (QueryException $error) {
                self::assertSame((string) $state, (string) $error->getCode());
                self::assertSame((string) $state, $error->errorInfo[0]);
            }
            self::assertFalse($returned, 'Retryable SQLSTATE must not return success.');
            self::assertSame(1, $attempts);
            self::assertSame($baseline + 1, $sequence());
            self::assertSame(0, $marker());
            self::assertSame(0, DB::transactionLevel());
            self::assertFalse(DB::connection()->getPdo()->inTransaction());

            // Explicit new invocation only: authorize again inside a new
            // transaction, never reuse the previous request context.
            $result = DB::transaction(function () use ($owner, $pair, $guard, &$attempts): string {
                $attempts++;
                DB::selectOne("SELECT nextval('p5_guard_attempt_probe') AS n");
                $initial = $guard->authorize($owner, $pair['access_token']);
                self::assertSame(1, DB::table('p5_guard_expiry_probe')->where('owner_id', $owner->id)
                    ->where('phase', 'staged')->where('marker', 0)->update(['marker' => 1]));
                self::assertEquals($initial, $guard->authorize($owner, $pair['access_token']));
                return 'synthetic-committed';
            }, 1);
            self::assertSame('synthetic-committed', $result);
            self::assertSame(2, $attempts);
            self::assertSame($baseline + 2, $sequence());
            self::assertSame(1, $marker());
            self::assertSame(0, DB::transactionLevel());
            self::assertFalse(DB::connection()->getPdo()->inTransaction());
        }
    }

    private function retryFaults(): array
    {
        return [
            '40001' => <<<'SQL'
                DO $probe$ BEGIN RAISE EXCEPTION USING ERRCODE = '40001', MESSAGE = 'Synthetic serialization failure'; END; $probe$
                SQL,
            '40P01' => <<<'SQL'
                DO $probe$ BEGIN RAISE EXCEPTION USING ERRCODE = '40P01', MESSAGE = 'Synthetic deadlock failure'; END; $probe$
                SQL,
        ];
    }

    private function assertExplicitRetryRejectsObsoleteCredential(): void
    {
        $guard = app(RetainedDeviceMutationAuthorization::class);
        $service = app(DeviceSessionService::class);
        $peer = DB::connection('p5_retained_probe');
        foreach ($this->retryFaults() as $state => $sql) {
            foreach (['revoke', 'rotate', 'expiry'] as $transition) {
                [$owner, $pair] = $this->owner('obsolete-'.strtolower((string) $state).'-'.$transition);
                $oldToken = PersonalAccessToken::findToken($pair['access_token']);
                if ($transition === 'expiry') {
                    // Establish the credential deadline before the first call.
                    // Advance only the test clock later, not the persisted row.
                    DB::table('personal_access_tokens')->where('id', $oldToken->id)
                        ->update(['expires_at' => now()->addMinute()]);
                }
                DB::table('p5_guard_expiry_probe')->insert(['owner_id' => $owner->id, 'phase' => 'staged']);
                $marker = fn () => $peer->table('p5_guard_expiry_probe')
                    ->where('owner_id', $owner->id)->where('phase', 'staged')->value('marker');
                $sequence = fn () => (int) $peer->selectOne('SELECT last_value FROM p5_guard_attempt_probe')->last_value;
                $baseline = $sequence();
                $calls = 0;
                try {
                    DB::transaction(function () use ($owner, $pair, $guard, $sql, &$calls): void {
                        $calls++;
                        DB::selectOne("SELECT nextval('p5_guard_attempt_probe') AS n");
                        $first = $guard->authorize($owner, $pair['access_token']);
                        self::assertSame('access', $first->role);
                        self::assertSame(1, DB::table('p5_guard_expiry_probe')->where('owner_id', $owner->id)
                            ->where('phase', 'staged')->update(['marker' => 1]));
                        self::assertEquals($first, $guard->authorize($owner, $pair['access_token']));
                        DB::unprepared($sql);
                    }, 1);
                    self::fail('Initial fault returned success.');
                } catch (QueryException $error) {
                    self::assertSame((string) $state, (string) $error->getCode());
                    self::assertSame((string) $state, $error->errorInfo[0]);
                }
                self::assertSame(1, $calls);
                self::assertSame($baseline + 1, $sequence());
                self::assertSame(0, $marker());
                self::assertSame(0, DB::transactionLevel());
                self::assertFalse(DB::connection()->getPdo()->inTransaction());

                $next = null;
                if ($transition === 'revoke') {
                    $service->revokeCurrentFamily($owner);
                } elseif ($transition === 'rotate') {
                    $next = $service->rotate($owner->withAccessToken(PersonalAccessToken::findToken($pair['refresh_token'])));
                    $owner->withAccessToken($oldToken);
                }
                $family = fn () => (array) $peer->table('device_sessions')->where('id', $pair['session_id'])
                    ->first(['generation', 'revoked_at', 'expires_at']);
                $bindings = fn () => $peer->table('device_session_credentials')->where('session_id', $pair['session_id'])
                    ->orderBy('token_id')->get(['token_id', 'generation', 'role'])->map(fn ($row) => (array) $row)->all();
                $expiry = fn () => $peer->table('personal_access_tokens')->where('id', $oldToken->id)->value('expires_at');
                $beforeFamily = $family();
                $beforeBindings = $bindings();
                $beforeExpiry = $expiry();
                if ($transition === 'expiry') {
                    $this->travel(2)->minutes();
                }
                try {
                    if ($transition === 'expiry') {
                        self::assertTrue(\Carbon\CarbonImmutable::parse($beforeExpiry)->lessThanOrEqualTo(\Carbon\CarbonImmutable::now()));
                        self::assertTrue(\Carbon\CarbonImmutable::parse($beforeFamily['expires_at'])->greaterThan(\Carbon\CarbonImmutable::now()));
                    }
                    $reachedMutation = false;
                    try {
                        DB::transaction(function () use ($owner, $pair, $guard, &$calls, &$reachedMutation): void {
                            $calls++;
                            DB::selectOne("SELECT nextval('p5_guard_attempt_probe') AS n");
                            $guard->authorize($owner, $pair['access_token']);
                            $reachedMutation = true;
                            DB::table('p5_guard_expiry_probe')->where('owner_id', $owner->id)
                                ->where('phase', 'staged')->update(['marker' => 1]);
                        }, 1);
                        self::fail('Obsolete credential admitted to explicit retry.');
                    } catch (AuthenticationException $error) {
                        self::assertSame(__('auth.token_invalid'), $error->getMessage());
                    }
                    self::assertFalse($reachedMutation);
                    self::assertSame(2, $calls);
                    self::assertSame($baseline + 2, $sequence());
                    self::assertSame(0, $marker());
                    self::assertSame($beforeFamily, $family());
                    self::assertSame($beforeBindings, $bindings());
                    self::assertSame($beforeExpiry, $expiry());
                    self::assertSame(0, DB::transactionLevel());
                    self::assertFalse(DB::connection()->getPdo()->inTransaction());
                } finally {
                    if ($transition === 'expiry') {
                        $this->travelBack();
                    }
                }

                // A genuinely current rotated credential may start a separate
                // new invocation; the previous failed context is never reused.
                if ($next !== null) {
                    $owner->withAccessToken(PersonalAccessToken::findToken($next['access_token']));
                    DB::transaction(function () use ($owner, $next, $guard, &$calls): void {
                        $calls++;
                        DB::selectOne("SELECT nextval('p5_guard_attempt_probe') AS n");
                        $current = $guard->authorize($owner, $next['access_token']);
                        self::assertSame(2, $current->generation);
                        self::assertSame(1, DB::table('p5_guard_expiry_probe')->where('owner_id', $owner->id)
                            ->where('phase', 'staged')->where('marker', 0)->update(['marker' => 1]));
                        self::assertEquals($current, $guard->authorize($owner, $next['access_token']));
                    }, 1);
                    self::assertSame(3, $calls);
                    self::assertSame($baseline + 3, $sequence());
                    self::assertSame(1, $marker());
                    self::assertSame($beforeFamily, $family());
                    self::assertSame($beforeBindings, $bindings());
                    self::assertSame(0, DB::transactionLevel());
                    self::assertFalse(DB::connection()->getPdo()->inTransaction());
                }
            }
        }
    }

    private function assertBoundaryWitness(Process $worker, int $expected): void
    {
        $output = $worker->getOutput();
        self::assertSame($expected, substr_count($output, "BOUNDARY_OK\n"));
        self::assertSame(1, substr_count($output, "OUTER_CLEAN\n"));
        self::assertTrue(str_ends_with($output, "OUTER_CLEAN\nRESULT=authorized\n")
            || str_ends_with($output, "OUTER_CLEAN\nRESULT=auth-denied\n"));
        self::assertSame('', $worker->getErrorOutput());
    }

    private function assertRowHeld(string $table, int|string $id, int|string $otherId): void
    {
        $peer = DB::connection('p5_retained_probe');
        try {
            $peer->selectOne('SELECT id FROM '.$table.' WHERE id = ? FOR NO KEY UPDATE NOWAIT', [$id]);
            self::fail('Required authorization row was not retained.');
        } catch (QueryException $error) {
            self::assertSame('55P03', (string) $error->getCode());
        }
        self::assertNotNull($peer->selectOne('SELECT id FROM '.$table.' WHERE id = ? FOR NO KEY UPDATE NOWAIT', [$otherId]));
    }

    private function rejectBoundary(callable $attempt): void
    {
        try {
            $attempt();
            self::fail('Unsupported authorization boundary admitted.');
        } catch (LogicException $error) {
            self::assertSame('Mutation authorization requires the owning outer PostgreSQL transaction.', $error->getMessage());
        }
    }

    private function rejectBearer(User $owner, string $bearer): void
    {
        try {
            DB::transaction(fn () => app(RetainedDeviceMutationAuthorization::class)->authorize($owner, $bearer));
            self::fail('Obsolete authorization admitted.');
        } catch (AuthenticationException) {
            self::assertTrue(true);
        }
    }

    private function mutateSession(User $owner, array $pair, string $command, ?array $proof): void
    {
        $service = app(DeviceSessionService::class);
        if ($command === 'recover') {
            self::assertSame(Password::PASSWORD_RESET, $service->recoverPassword($proof));
        } elseif ($command === 'rotate') {
            $service->rotate($owner->withAccessToken(PersonalAccessToken::findToken($pair['refresh_token'])));
        } else {
            $service->revokeCurrentFamily($owner);
        }
    }

    private function owner(string $label): array
    {
        $owner = User::create(['name' => 'Synthetic '.$label, 'email' => $label.'@example.test', 'password' => 'synthetic-only']);
        $pair = app(DeviceSessionService::class)->issue($owner, 'Synthetic retained device');
        $owner->withAccessToken(PersonalAccessToken::findToken($pair['access_token']));
        return [$owner, $pair];
    }

    private function recoveryProof(User $owner): array
    {
        return ['email' => $owner->email, 'token' => (new PasswordBrokerManager(app()))->broker('users')->createToken($owner),
            'password' => 'Synthetic-new-2040!', 'password_confirmation' => 'Synthetic-new-2040!'];
    }

    private function newWorker(string $schema, User $owner, array $pair, string $command, ?string $event = null, ?array $proof = null, ?string $fault = null): Process
    {
        $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_held_alert.php'), $schema,
            (string) $owner->id, $command], base_path(), [
            'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
            'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) config('database.connections.pgsql.host'),
            'DB_PORT' => (string) config('database.connections.pgsql.port'),
            'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
            'DB_PASSWORD' => (string) config('database.connections.pgsql.password'), 'DB_URL' => false,
            'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
            'PGAPPNAME' => $schema, 'P5_RETAINED_WORKER_TAG' => $schema,
            'P5_RETAINED_PRE_READY_FAULT' => $fault ?? false,
        ]);
        $worker->setInput(json_encode(['bearer' => $pair[$command === 'rotate' ? 'refresh_token' : 'access_token'],
            'event' => $event, 'recovery' => $proof], JSON_THROW_ON_ERROR));
        $worker->setTimeout(25);
        return $worker;
    }

    private function start(string $schema, User $owner, array $pair, string $command, array &$workers, ?string $event = null, ?array $proof = null): array
    {
        $worker = $this->newWorker($schema, $owner, $pair, $command, $event, $proof);
        $workers[] = $worker;
        $worker->start();
        $this->awaitOutputPrefix($worker, '/^READY=([0-9]+)\n/');
        self::assertSame(1, preg_match('/^READY=([0-9]+)\n/', $worker->getOutput(), $match));
        $pid = (int) $match[1];
        self::assertNotSame((int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid, $pid);
        // A very fast worker may finish before the observer queries activity.
        // The worker itself verifies its startup tag before emitting READY.
        return [$worker, $pid];
    }

    private function awaitOutputPrefix(Process $worker, string $pattern): void
    {
        $received = '';
        $worker->waitUntil(static function ($type, $chunk) use (&$received, $pattern): bool {
            if ($type === Process::OUT) {
                $received .= $chunk;
            }
            return preg_match($pattern, $received) === 1;
        });
        // A fast exit can occur while Process updates its status. Inspect the
        // actual accumulated stdout, including the final drained bytes.
        self::assertSame(1, preg_match($pattern, $worker->getOutput()), 'Expected complete synthetic worker prefix.');
    }

    private function assertPreReadyWorkerFailures(string $schema, array &$workers): void
    {
        [$owner, $pair] = $this->owner('pre-ready-failures');
        $observer = DB::connection('p5_retained_observer');
        $schemaExists = fn () => $observer->table('pg_catalog.pg_namespace')->where('nspname', $schema)->exists();
        $this->assertWorkerConnectionsGone($schema);

        // Startup command rejection happens before the worker opens its
        // scoped connection. A separate injected exit occurs after connection
        // identity/tag validation but before any bearer processing or READY.
        foreach ([
            ['invalid-startup-probe', null, 2, ''],
            ['authorize', 'exit', 23, "PRE_READY\n"],
        ] as [$command, $fault, $code, $expectedOutput]) {
            $worker = $this->newWorker($schema, $owner, $pair, $command, null, null, $fault);
            $workers[] = $worker;
            $worker->start();
            self::assertSame($code, $worker->wait());
            self::assertFalse($worker->isRunning());
            self::assertFalse($worker->isSuccessful());
            self::assertSame($expectedOutput, $worker->getOutput());
            self::assertSame('', $worker->getErrorOutput());
            $this->assertWorkerConnectionsGone($schema);
            self::assertTrue($schemaExists());
        }

        // Real worker connection, deliberately stopped before READY while
        // executing a bounded synthetic server sleep. No database PID kill.
        $worker = $this->newWorker($schema, $owner, $pair, 'authorize', null, null, 'hold');
        $workers[] = $worker;
        $worker->start();
        $this->awaitOutputPrefix($worker, '/^PRE_READY\n/');
        $worker->setTimeout(8);
        try {
            self::assertTrue($worker->isRunning());
            $sessions = $observer->table('pg_catalog.pg_stat_activity')
                ->where('datname', 'vaultflow_test')->where('application_name', $schema)->pluck('pid');
            self::assertCount(1, $sessions);
            $pid = (int) $sessions->first();
            self::assertNotSame((int) $observer->selectOne('SELECT pg_backend_pid() AS pid')->pid, $pid);
            try {
                $this->dropSyntheticSchema($schema, 200);
                self::fail('Schema dropped while pre-READY worker was connected.');
            } catch (LogicException $error) {
                self::assertSame('Synthetic worker PostgreSQL connection did not disappear.', $error->getMessage());
            }
            self::assertTrue($schemaExists());
            self::assertSame("PRE_READY\n", $worker->getOutput());
            try {
                $worker->wait();
                self::fail('Pre-READY worker did not time out.');
            } catch (ProcessTimedOutException $error) {
                self::assertTrue($error->isGeneralTimeout());
            }
        } finally {
            $worker->stop(1);
        }
        self::assertFalse($worker->isRunning());
        self::assertSame("PRE_READY\n", $worker->getOutput());
        self::assertSame('', $worker->getErrorOutput());
        // PostgreSQL may not notice client socket closure until the running
        // statement ends. Allow the full bounded sleep/statement window
        // rather than assuming process exit instantly cancels server work.
        $this->assertWorkerConnectionsGone($schema, $pid, 22000);
        $this->assertWorkerConnectionsGone($schema);
        self::assertTrue($schemaExists());
        self::assertTrue(DB::table('p5_guard_expiry_probe')->exists());
    }

    private function assertBlockedByParent(int $pid): void
    {
        $deadline = hrtime(true) + 5_000_000_000;
        do {
            $blocked = DB::selectOne('SELECT pg_backend_pid() = ANY(pg_blocking_pids(CAST(? AS integer))) AS blocked', [$pid]);
            if ($blocked->blocked === true) {
                self::assertTrue(true);
                return;
            }
            usleep(20_000);
        } while (hrtime(true) < $deadline);
        self::fail('Independent worker did not wait for the parent PostgreSQL transaction.');
    }

    private function finish(Process $worker, string $expected): void
    {
        $worker->wait();
        self::assertTrue($worker->isSuccessful(), 'Independent alert worker failed.');
        self::assertFalse($worker->isRunning());
        self::assertSame('', $worker->getErrorOutput());
        $output = $worker->getOutput();
        self::assertSame(1, preg_match_all('/^READY=([0-9]+)$/m', $output, $ready));
        self::assertSame(1, preg_match_all('/^RESULT=([a-z-]+)$/m', $output, $match));
        self::assertSame($expected, $match[1][0]);
        self::assertTrue(str_ends_with($output, 'RESULT='.$expected."\n"));
        $this->assertWorkerConnectionsGone(
            DB::selectOne('SELECT current_schema() AS name')->name, (int) $ready[1][0]);
    }

    private function assertWorkerConnectionsGone(string $schema, ?int $pid = null, int $waitMs = 5000): void
    {
        // Dedicated bounded autocommit observer; known PIDs are checked even
        // if their application name changes. PID reuse is conservatively held.
        $observer = DB::connection('p5_retained_observer');
        self::assertSame(0, $observer->transactionLevel());
        self::assertFalse($observer->getPdo()->inTransaction());
        $deadline = hrtime(true) + $waitMs * 1_000_000;
        do {
            $query = $observer->table('pg_catalog.pg_stat_activity')->where('datname', 'vaultflow_test');
            if ($pid !== null) {
                $query->where('pid', $pid);
            } else {
                $query->where('application_name', $schema);
            }
            if (! $query->exists()) {
                self::assertTrue(true);
                return;
            }
            usleep(20_000);
        } while (hrtime(true) < $deadline);
        throw new LogicException('Synthetic worker PostgreSQL connection did not disappear.');
    }

    private function dropSyntheticSchema(string $schema, int $waitMs = 5000): void
    {
        if (! preg_match('/^p5_alert_race_[a-f0-9]{16}$/D', $schema)) {
            throw new LogicException('Invalid synthetic schema.');
        }
        $this->assertWorkerConnectionsGone($schema, null, $waitMs);
        $observer = DB::connection('p5_retained_observer');
        self::assertSame('vaultflow_test', $observer->selectOne('SELECT current_database() AS name')->name);
        // No retry on timeout, and all DDL is rolled back on failure.
        $observer->transaction(function () use ($observer, $schema): void {
            $observer->statement("SET LOCAL lock_timeout = '1s'");
            $observer->statement("SET LOCAL statement_timeout = '2s'");
            $observer->statement('DROP SCHEMA "'.$schema.'" CASCADE');
        }, 1);
    }

    private function assertSchemaRetainedOnUnsafeCleanup(string $schema): void
    {
        $peer = DB::connection('p5_retained_probe');
        $observer = DB::connection('p5_retained_observer');
        $schemaExists = fn () => $observer->table('pg_catalog.pg_namespace')->where('nspname', $schema)->exists();
        $originalName = $peer->selectOne("SELECT current_setting('application_name') AS name")->name;
        $pid = (int) $peer->selectOne('SELECT pg_backend_pid() AS pid')->pid;
        self::assertNotSame((int) $observer->selectOne('SELECT pg_backend_pid() AS pid')->pid, $pid);
        try {
            $peer->selectOne("SELECT set_config('application_name', ?, false)", [$schema]);
            try {
                $this->dropSyntheticSchema($schema, 200);
                self::fail('Schema dropped while a tagged synthetic peer remained.');
            } catch (LogicException $error) {
                self::assertSame('Synthetic worker PostgreSQL connection did not disappear.', $error->getMessage());
            }
            self::assertTrue($schemaExists());
        } finally {
            $peer->selectOne("SELECT set_config('application_name', ?, false)", [$originalName]);
        }

        // A known PID must remain detectable independently of its tag.
        try {
            $this->assertWorkerConnectionsGone($schema, $pid, 200);
            self::fail('Live known peer PID was missed.');
        } catch (LogicException $error) {
            self::assertSame('Synthetic worker PostgreSQL connection did not disappear.', $error->getMessage());
        }

        // An untagged connection can still hold a relation lock. The server
        // must bound DROP and rollback any partial DDL, not kill the peer.
        $peer->beginTransaction();
        try {
            $peer->statement('LOCK TABLE p5_guard_expiry_probe IN ACCESS SHARE MODE');
            try {
                $this->dropSyntheticSchema($schema, 200);
                self::fail('Locked schema unexpectedly dropped.');
            } catch (QueryException $error) {
                self::assertSame('55P03', (string) $error->getCode());
            }
            self::assertTrue($schemaExists());
            self::assertSame(0, $observer->transactionLevel());
            self::assertFalse($observer->getPdo()->inTransaction());
            self::assertTrue($peer->getPdo()->inTransaction());
        } finally {
            $peer->rollBack();
        }
        self::assertTrue($schemaExists());
        self::assertTrue($peer->table('p5_guard_expiry_probe')->exists());
    }
}
