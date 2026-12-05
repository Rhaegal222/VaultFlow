<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Data\Auth\LoginData;
use App\Services\AuthService;
use Illuminate\Support\Facades\Password;
use App\Services\Auth\DeviceSessionService;
use App\Services\Auth\DeviceSessionAuthentication;
use Illuminate\Support\Facades\Cache;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;

$schema = $argv[1] ?? '';
if (! $app->environment('testing') || config('database.default') !== 'pgsql'
    || config('database.connections.pgsql.database') !== 'vaultflow_test'
    || config('database.connections.pgsql.url')
    || ! preg_match('/^p5_session_test_[a-f0-9]{16}$/D', $schema)) {
    exit(2);
}
try {
    config(['database.connections.pgsql.search_path' => $schema]);
    DB::purge('pgsql');
    $scope = DB::selectOne('SELECT current_database() AS database, current_schema() AS schema');
    if ($scope->database !== 'vaultflow_test' || $scope->schema !== $schema) {
        exit(2);
    }
    $user = User::findOrFail((int) $argv[3]);
    $command = $argv[5];
    if (! in_array($command, ['rotate', 'revoke', 'complete', 'recover', 'legacy-login'], true)) {
        exit(2);
    }
    // Test-only simulation of already authenticated concurrent requests; no bearer in argv or output.
    $token = null;
    if (in_array($command, ['rotate', 'revoke', 'complete'], true)) {
        $token = $user->tokens()->findOrFail((int) $argv[4]);
        $user->withAccessToken($token);
    }
    // Only fabricated test credentials, sent via stdin, never argv or output.
    // Seed separate process-local OTP caches to prove the database guard is
    // sufficient even when both workers hold the same previously valid proof.
    $proof = null;
    if ($command === 'complete') {
        $proof = json_decode(stream_get_contents(STDIN), true, 8, JSON_THROW_ON_ERROR);
        if (! is_array($proof) || ! is_string($proof['bearer'] ?? null)
            || ! is_string($proof['code'] ?? null)
            || config('cache.default') !== 'array') {
            exit(2);
        }
        Cache::put('2fa_code_'.$user->id.'_'.$token->id, $proof['code'], now()->addMinutes(5));
    }
    if (in_array($command, ['recover', 'legacy-login'], true)) {
        $proof = json_decode(stream_get_contents(STDIN), true, 8, JSON_THROW_ON_ERROR);
        if (! is_array($proof) || ($proof['email'] ?? null) !== $user->email) {
            exit(2);
        }
        // Only the isolated test DB can reach this worker path.
        config(['session.driver' => 'database', 'session.connection' => null, 'session.table' => 'sessions']);
    }
    $lock = (int) $argv[2];
    fwrite(STDOUT, "READY\n");
    fflush(STDOUT);
    DB::select('SELECT pg_advisory_lock_shared(?)', [$lock]);
    try {
        $service = new DeviceSessionService;
        if ($command === 'rotate') {
            $service->rotate($user);
        } elseif ($command === 'revoke') {
            $service->revokeCurrentFamily($user);
        } elseif ($command === 'complete') {
            app(DeviceSessionAuthentication::class)->complete($user, $proof['bearer'], $proof['code']);
        } elseif ($command === 'recover') {
            $status = $service->recoverPassword($proof);
            if ($status === Password::INVALID_TOKEN) {
                throw new AuthenticationException('Synthetic recovery proof consumed.');
            }
            if ($status !== Password::PASSWORD_RESET) {
                throw new RuntimeException('Unexpected synthetic recovery outcome.');
            }
        } else {
            app(AuthService::class)->login(new LoginData($user->email, $proof['old_password'], 'Synthetic concurrent legacy'));
        }
        $outcome = $command;
    } catch (AuthenticationException) {
        $outcome = 'denied';
    } finally {
        DB::select('SELECT pg_advisory_unlock_shared(?)', [$lock]);
    }
    fwrite(STDOUT, 'RESULT='.$outcome."\n");
} catch (Throwable) {
    fwrite(STDERR, "Independent session worker failed.\n");
    exit(1);
}
