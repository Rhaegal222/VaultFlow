<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Data\Transactions\TransactionData;
use App\Models\User;
use App\Services\Auth\DeviceSessionService;
use App\Services\Auth\PasswordRecoveryAdmission;
use App\Services\TransactionService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\Support\SyntheticPostgresDatabase;

try {
    $lease = SyntheticPostgresDatabase::workerDatabase();
    if ($lease === null || DB::selectOne('SELECT current_schema() AS name')->name !== 'public'
        || DB::transactionLevel() !== 0 || DB::connection()->getPdo()->inTransaction()) {
        exit(2);
    }
    config(['session.driver' => 'database', 'session.connection' => null, 'session.table' => 'sessions']);
    DB::statement("SET statement_timeout = '35s'");
    DB::statement("SET lock_timeout = '30s'");
    $input = json_decode(stream_get_contents(STDIN), true, 16, JSON_THROW_ON_ERROR);
    $mode = $input['mode'] ?? null;
    if (!in_array($mode, ['admission', 'import', 'recover'], true)) {
        exit(2);
    }
    $owner = null;
    if ($mode !== 'admission') {
        $owner = User::findOrFail((int) $input['owner']);
        if ($mode === 'import') {
            $token = PersonalAccessToken::findToken($input['bearer']);
            if ($token === null || (string) $token->tokenable_id !== (string) $owner->id
                || $token->tokenable_type !== $owner->getMorphClass()) {
                exit(2);
            }
            $owner->withAccessToken($token);
        } elseif (($input['proof']['email'] ?? null) !== $owner->email) {
            exit(2);
        }
    }
    // Actual independently authenticated/preloaded context before waiting.
    $pid = (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid;
    fwrite(STDOUT, "READY ".$pid."\n");
    fflush(STDOUT);
    if ($mode === 'admission') {
        $result = app(PasswordRecoveryAdmission::class)->admit('reset', $input['email'], $input['ip']);
        $status = $result ? 'admitted' : 'limited';
    } elseif ($mode === 'recover') {
        $result = app(DeviceSessionService::class)->recoverPassword($input['proof']);
        $status = $result === Password::PASSWORD_RESET ? 'recovered' : 'invalid-proof';
    } else {
        $result = app(TransactionService::class)->importAuthenticatedBatch($owner,
            [TransactionData::from($input['row'])], $input['operation'], $input['bearer']);
        $status = $result['replayed'] ? 'replayed' : 'created';
    }
    if (SyntheticPostgresDatabase::workerDatabase() !== $lease
        || DB::transactionLevel() !== 0 || DB::connection()->getPdo()->inTransaction()
        || (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid !== $pid) {
        exit(2);
    }
    fwrite(STDOUT, $status."\n");
    exit(0);
} catch (AuthenticationException) {
    // No request/credential/exception text in worker output.
    if (!isset($lease, $pid) || SyntheticPostgresDatabase::workerDatabase() !== $lease
        || DB::transactionLevel() !== 0 || DB::connection()->getPdo()->inTransaction()
        || (int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid !== $pid) {
        exit(2);
    }
    fwrite(STDOUT, "denied\n");
    exit(0);
} catch (Throwable) {
    fwrite(STDOUT, "failed\n");
    exit(2);
}
