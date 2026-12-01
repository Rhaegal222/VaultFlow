<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Services\Alerts\AlertNotificationConsentJournal;
use App\Services\Alerts\HeldNotificationIntentJournal;
use App\Services\Auth\DeviceSessionService;
use App\Services\Auth\RetainedDeviceMutationAuthorization;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\SyntheticHeldAlert;

$schema = $argv[1] ?? '';
$command = $argv[3] ?? '';
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'vaultflow_test'
    || config('database.connections.pgsql.url')
    || ! preg_match('/^p5_alert_race_[a-f0-9]{16}$/D', $schema)
    || ! in_array($command, ['opt-out', 'device-opt-out', 'revoke', 'rotate', 'recover', 'open', 'attach', 'authorize', 'natural-expiry'], true)) {
    exit(2);
}
try {
    config(['database.connections.pgsql.search_path' => $schema]);
    DB::purge('pgsql');
    $scope = DB::selectOne('SELECT current_database() AS database, current_schema() AS schema, pg_backend_pid() AS pid');
    if ($scope->database !== 'vaultflow_test' || $scope->schema !== $schema) {
        exit(2);
    }
    DB::statement("SET lock_timeout = '12s'");
    DB::statement("SET statement_timeout = '20s'");
    DB::statement("SET idle_in_transaction_session_timeout = '20s'");
    // Retained suite supplies a unique synthetic application name at startup,
    // including before READY. Other callers need not opt in to this probe.
    if (getenv('P5_RETAINED_WORKER_TAG') !== false
        && (getenv('P5_RETAINED_WORKER_TAG') !== $schema
            || DB::selectOne("SELECT current_setting('application_name') AS name")->name !== $schema)) {
        exit(2);
    }
    // Explicit test-only failure injection after identity and tag checks,
    // before bearer processing. Never enabled by the ordinary worker path.
    $preReadyFault = getenv('P5_RETAINED_PRE_READY_FAULT');
    if ($preReadyFault !== false) {
        if (getenv('P5_RETAINED_WORKER_TAG') !== $schema || $command !== 'authorize'
            || ! in_array($preReadyFault, ['exit', 'hold'], true)) {
            exit(2);
        }
        fwrite(STDOUT, "PRE_READY\n");
        fflush(STDOUT);
        if ($preReadyFault === 'exit') {
            exit(23);
        }
        DB::selectOne('SELECT pg_sleep(15)');
        exit(24);
    }
    $input = json_decode(stream_get_contents(STDIN), true, 8, JSON_THROW_ON_ERROR);
    $bearer = $input['bearer'];
    $owner = User::findOrFail((int) $argv[2]);
    $token = PersonalAccessToken::findToken($bearer);
    if ($token === null) {
        exit(2);
    }
    $owner->withAccessToken($token);
    fwrite(STDOUT, "READY=".$scope->pid."\n");
    fflush(STDOUT);

    if ($command === 'natural-expiry') {
        // Test-only peer-row probe. Both checks use the actual P5 guard, not
        // a mock, and denial escapes the callback so staged writes roll back.
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        try {
            $outcome = DB::transaction(function () use ($owner, $bearer, $connection, $pdo, $scope): string {
                $guard = app(RetainedDeviceMutationAuthorization::class);
                // Synthetic-only identity witness; assigning an XID is intentional
                // here. Never expose a database identity in a production response.
                $identity = $connection->selectOne('SELECT pg_backend_pid() AS pid, pg_current_xact_id()::text AS xid');
                $assertBoundary = static function () use ($connection, $pdo, $scope, $identity): void {
                    $current = $connection->selectOne('SELECT pg_backend_pid() AS pid, pg_current_xact_id()::text AS xid');
                    if (DB::connection() !== $connection || $connection->getPdo() !== $pdo
                        || $connection->transactionLevel() !== 1 || ! $pdo->inTransaction()
                        || (int) $current->pid !== (int) $scope->pid
                        || (int) $identity->pid !== (int) $scope->pid
                        || $current->xid !== $identity->xid) {
                        throw new RuntimeException('Unexpected synthetic transaction boundary.');
                    }
                    fwrite(STDOUT, "BOUNDARY_OK\n");
                    fflush(STDOUT);
                };
                $assertBoundary();
                $initial = $guard->authorize($owner, $bearer);
                $assertBoundary();
                fwrite(STDOUT, "AUTHORIZED\n");
                fflush(STDOUT);
                $rows = DB::table('p5_guard_expiry_probe')->where('owner_id', $owner->id);
                if ((clone $rows)->where('phase', 'account')->lockForUpdate()->first() === null
                    || $guard->authorize($owner, $bearer) != $initial) {
                    throw new RuntimeException('Unexpected synthetic guard context.');
                }
                $assertBoundary();
                if ((clone $rows)->where('phase', 'staged')->update(['marker' => 1]) !== 1) {
                    throw new RuntimeException('Missing synthetic marker.');
                }
                fwrite(STDOUT, "STAGED\n");
                fflush(STDOUT);
                if ((clone $rows)->where('phase', 'final')->lockForUpdate()->first() === null
                    || $guard->authorize($owner, $bearer) != $initial) {
                    throw new RuntimeException('Unexpected synthetic final context.');
                }
                $assertBoundary();
                return 'authorized';
            }, 1);
        } catch (AuthenticationException) {
            $outcome = 'auth-denied';
        }
        if (DB::connection() !== $connection || $connection->getPdo() !== $pdo
            || $connection->transactionLevel() !== 0 || $pdo->inTransaction()
            || (int) $connection->selectOne('SELECT pg_backend_pid() AS pid')->pid !== (int) $scope->pid) {
            throw new RuntimeException('Unexpected synthetic outer cleanup.');
        }
        fwrite(STDOUT, "OUTER_CLEAN\n");
        fwrite(STDOUT, "RESULT=".$outcome."\n");
        exit(0);
    }

    $outcome = DB::transaction(function () use ($owner, $bearer, $command, $input): string {
        if ($command === 'authorize') {
            // No domain mutation is simulated here; this is a retained guard probe.
            try {
                $context = app(RetainedDeviceMutationAuthorization::class)->authorize($owner, $bearer);
            } catch (AuthenticationException) {
                return 'auth-denied';
            }
            if ($context->ownerId !== (int) $owner->id || $context->role !== 'access') {
                throw new RuntimeException('Unexpected synthetic authorization context.');
            }
            return 'authorized';
        }
        if (in_array($command, ['opt-out', 'device-opt-out'], true)) {
            app(AlertNotificationConsentJournal::class)->record($owner, $bearer,
                $command === 'opt-out' ? 'owner' : 'device', false);
            return $command;
        }
        if ($command === 'rotate') {
            app(DeviceSessionService::class)->rotate($owner);
            return 'rotate';
        }
        if ($command === 'recover') {
            config(['session.driver' => 'database', 'session.connection' => null, 'session.table' => 'sessions']);
            if (app(DeviceSessionService::class)->recoverPassword($input['recovery']) !== Password::PASSWORD_RESET) {
                throw new RuntimeException('Unexpected synthetic recovery result.');
            }
            return 'recover';
        }
        if ($command === 'revoke') {
            app(DeviceSessionService::class)->revokeCurrentFamily($owner);
            return 'revoke';
        }
        $event = $command === 'open' ? SyntheticHeldAlert::open($owner) : $input['event'];
        try {
            $result = app(HeldNotificationIntentJournal::class)->prepareLocked($owner, $bearer, $event);
        } catch (AuthenticationException) {
            return 'auth-denied';
        } catch (LogicException $error) {
            if ($error->getMessage() !== 'Held notification intent is unavailable.') {
                throw $error;
            }
            return 'held-denied';
        }
        if ($result['status'] !== 'held_pending_evidence' || $result['notification_authority'] !== false) {
            throw new RuntimeException('Unexpected held result.');
        }
        return 'held';
    });
    fwrite(STDOUT, "RESULT=".$outcome."\n");
} catch (Throwable) {
    fwrite(STDERR, "Independent synthetic alert worker failed.\n");
    exit(1);
}
