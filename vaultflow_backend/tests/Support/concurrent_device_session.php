<?php

declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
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
    // Test-only simulation of already authenticated concurrent requests; no bearer in argv or output.
    $token = $user->tokens()->findOrFail((int) $argv[4]);
    $user->withAccessToken($token);
    $command = $argv[5];
    if (! in_array($command, ['rotate', 'revoke', 'complete'], true)) {
        exit(2);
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
        } else {
            app(DeviceSessionAuthentication::class)->complete($user, $proof['bearer'], $proof['code']);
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
