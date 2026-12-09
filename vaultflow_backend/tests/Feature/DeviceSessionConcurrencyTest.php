<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\DeviceSessionService;
use App\Services\Auth\DeviceSessionAuthentication;
use Illuminate\Database\QueryException;
use Illuminate\Auth\Passwords\PasswordBrokerManager;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class DeviceSessionConcurrencyTest extends TestCase
{
    public function test_database_binding_and_independent_family_races(): void
    {
        self::assertTrue(app()->environment('testing'));
        self::assertSame('pgsql', config('database.default'));
        self::assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $schema = 'p5_session_test_'.bin2hex(random_bytes(8));
        DB::connection('pgsql')->statement('CREATE SCHEMA "'.$schema.'"');
        try {
            config(['database.connections.p5_session_test' => array_replace(config('database.connections.pgsql'), ['search_path' => $schema])]);
            DB::setDefaultConnection('p5_session_test');
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            foreach (['0001_01_01_000000_create_users_table.php', '2025_12_28_133219_create_personal_access_tokens_table.php', '2026_11_30_010000_create_device_sessions.php'] as $file) {
                (require database_path('migrations/'.$file))->up();
            }
            // The isolated schema uses only the minimal auth columns needed by this test.
            DB::statement('ALTER TABLE users ADD COLUMN two_factor_enabled boolean NOT NULL DEFAULT false');
            $extension = require database_path('migrations/2026_11_30_010100_bind_device_credential_integrity.php');
            $extension->up();
            $extension->down();
            $extension->up();
            $guard = require database_path('migrations/2026_11_30_010200_guard_device_session_transitions.php');
            $guard->up();
            $guard->down();
            $guard->up();
            $history = require database_path('migrations/2026_11_30_010300_create_device_credential_consumptions.php');
            $history->up();
            $history->down();
            $history->up();

            $owner = User::create(['name' => 'Synthetic owner', 'email' => 'owner@example.test', 'password' => 'synthetic-only']);
            $other = User::create(['name' => 'Synthetic other', 'email' => 'other@example.test', 'password' => 'synthetic-only']);
            $service = new DeviceSessionService;
            config(['database.connections.p5_session_probe' => array_replace(config('database.connections.pgsql'), ['search_path' => $schema])]);
            self::assertSame($schema, DB::connection('p5_session_probe')->selectOne('SELECT current_schema() AS name')->name);
            self::assertNotSame((int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid,
                (int) DB::connection('p5_session_probe')->selectOne('SELECT pg_backend_pid() AS pid')->pid);
            $first = DB::transaction(function () use ($service, $owner, $other): array {
                $issued = $service->issue($owner, 'Synthetic A');
                $this->assertOwnerMutationLock((int) $owner->id, (int) $other->id);
                return $issued;
            });
            $second = $service->issue($other, 'Synthetic B');
            $access = PersonalAccessToken::findToken($first['access_token']);
            $refresh = PersonalAccessToken::findToken($first['refresh_token']);
            $foreign = PersonalAccessToken::findToken($second['access_token']);
            self::assertNotNull($access);
            self::assertNotNull($refresh);
            self::assertNotNull($foreign);
            // Direct SQL cannot rebind the owner, role, generation or mutate the referenced token.
            $this->reject(fn () => DB::table('device_session_credentials')->where('token_id', $access->id)->update(['user_id' => $other->id]));
            $this->reject(fn () => DB::table('device_session_credentials')->where('token_id', $access->id)->update(['generation' => 2]));
            $this->reject(fn () => DB::table('device_session_credentials')->where('token_id', $access->id)->update(['role' => 'refresh']));
            $this->reject(fn () => DB::table('personal_access_tokens')->where('id', $access->id)->update(['tokenable_id' => $other->id]));
            $this->reject(fn () => DB::table('personal_access_tokens')->where('id', $access->id)->update(['abilities' => '["issue-access-token"]']));
            $this->reject(fn () => DB::table('device_session_credentials')->where('token_id', $foreign->id)->update(['session_id' => $first['session_id']]));
            $this->reject(fn () => DB::table('device_sessions')->where('id', $first['session_id'])->update(['generation' => 2]));

            self::assertSame(['denied', 'rotate'], $this->race($schema, (int) $owner->id, [[$refresh->id, 'rotate'], [$refresh->id, 'rotate']]));
            self::assertSame(2, (int) DB::table('device_sessions')->where('id', $first['session_id'])->value('generation'));
            self::assertSame(2, DB::table('device_credential_consumptions')->where('session_id', $first['session_id'])->where('generation', 1)->where('reason', 'rotated')->count());
            // GAP-26-01: the losing worker replayed the consumed refresh
            // credential, so reuse detection revokes the whole family
            // fail-closed instead of leaving the winner's credentials live.
            // A legitimate client must re-authenticate after such a race.
            self::assertNotNull(DB::table('device_sessions')->where('id', $first['session_id'])->value('revoked_at'));
            self::assertSame(0, DB::table('device_session_credentials')->where('session_id', $first['session_id'])->count());
            self::assertSame(4, DB::table('device_credential_consumptions')->where('session_id', $first['session_id'])->count());
            self::assertNull(PersonalAccessToken::findToken($first['access_token']));
            self::assertNull(PersonalAccessToken::findToken($first['refresh_token']));
            // The rotate-vs-revoke race needs a live family, so it runs on a
            // fresh one; the revoked family above stays revoked.
            $third = $service->issue($owner, 'Synthetic C');
            $current = DB::table('device_session_credentials')->where('session_id', $third['session_id'])->pluck('token_id', 'role');
            $result = $this->race($schema, (int) $owner->id, [[$current['refresh'], 'rotate'], [$current['access'], 'revoke']]);
            self::assertContains($result, [['denied', 'revoke'], ['denied', 'rotate']]);
            // GAP-26-01: whichever worker loses replays a consumed credential,
            // so the family ends revoked either way — by the winning revoke,
            // or by reuse detection after the winning rotation.
            self::assertNotNull(DB::table('device_sessions')->where('id', $third['session_id'])->value('revoked_at'));
            self::assertSame(0, DB::table('device_session_credentials')->where('session_id', $third['session_id'])->count());
            // Revoke wins: generation 1 revoked (2). Rotate wins: generation 1
            // rotated (2) plus generation 2 revoked by reuse detection (2).
            self::assertSame($result === ['denied', 'revoke'] ? 2 : 4, DB::table('device_credential_consumptions')->where('session_id', $third['session_id'])->count());
            self::assertSame(0, DB::table('device_credential_consumptions')->where('session_id', $second['session_id'])->count());
            self::assertNotNull(PersonalAccessToken::findToken($second['access_token']));
            self::assertNotNull(PersonalAccessToken::findToken($second['refresh_token']));

            // Competing completions begin with the same stale authenticated challenge.
            // Neither worker can rely on another process's OTP cache invalidation.
            $owner->forceFill(['two_factor_enabled' => true])->save();
            $unaffected = $service->issue($owner, 'Synthetic independent device');
            $challenge = $owner->createToken('Synthetic pending device', [DeviceSessionAuthentication::CHALLENGE_ABILITY], now()->addMinutes(5));
            $challengeId = $challenge->accessToken->getKey();
            $before = DB::table('device_sessions')->where('user_id', $owner->id)->count();
            $proof = ['bearer' => $challenge->plainTextToken, 'code' => (string) random_int(100000, 999999)];
            self::assertSame(['complete', 'denied'], $this->race($schema, (int) $owner->id,
                [[$challengeId, 'complete'], [$challengeId, 'complete']], $proof));
            self::assertNull(PersonalAccessToken::findToken($challenge->plainTextToken));
            self::assertSame($before + 1, DB::table('device_sessions')->where('user_id', $owner->id)->count());
            $newFamily = DB::table('device_sessions')->where('user_id', $owner->id)
                ->where('device_label', 'Synthetic pending device')->sole();
            self::assertSame(1, (int) $newFamily->generation);
            self::assertNull($newFamily->revoked_at);
            self::assertSame(['access', 'refresh'], DB::table('device_session_credentials')
                ->where('session_id', $newFamily->id)->orderBy('role')->pluck('role')->all());
            self::assertNotNull(PersonalAccessToken::findToken($unaffected['access_token']));
            self::assertNotNull(PersonalAccessToken::findToken($unaffected['refresh_token']));
            self::assertNotNull(PersonalAccessToken::findToken($second['access_token']));
            self::assertNotNull(PersonalAccessToken::findToken($second['refresh_token']));

            // Existing explicit single-family revocation must not affect another
            // device of the same owner or the newly completed challenge family.
            $unaffected = DB::transaction(function () use ($service, $owner, $other, $unaffected): array {
                $rotated = $service->rotate($owner->withAccessToken(PersonalAccessToken::findToken($unaffected['refresh_token'])));
                $this->assertOwnerMutationLock((int) $owner->id, (int) $other->id);
                self::assertSame(2, $rotated['generation']);
                return $rotated;
            });
            DB::transaction(function () use ($service, $owner, $other, $unaffected): void {
                $service->revokeCurrentFamily($owner->withAccessToken(PersonalAccessToken::findToken($unaffected['access_token'])));
                $this->assertOwnerMutationLock((int) $owner->id, (int) $other->id);
            });
            self::assertSame((int) $owner->id, (int) DB::connection('p5_session_probe')
                ->selectOne('SELECT id FROM users WHERE id = ? FOR NO KEY UPDATE NOWAIT', [$owner->id])->id);
            self::assertNull(PersonalAccessToken::findToken($unaffected['access_token']));
            self::assertNull(PersonalAccessToken::findToken($unaffected['refresh_token']));
            self::assertNull(DB::table('device_sessions')->where('id', $newFamily->id)->value('revoked_at'));
            self::assertSame(2, DB::table('device_session_credentials')->where('session_id', $newFamily->id)->count());
            self::assertNotNull(PersonalAccessToken::findToken($second['access_token']));
            // The same verified reset proof is presented by two independent
            // workers. Only one may commit, and every owner credential is gone.
            $broker = (new PasswordBrokerManager(app()))->broker('users');
            $proof = ['email' => $owner->email, 'token' => $broker->createToken($owner),
                'password' => 'Synthetic-recovery-one!', 'password_confirmation' => 'Synthetic-recovery-one!'];
            self::assertSame(['denied', 'recover'], $this->race($schema, (int) $owner->id,
                [[0, 'recover'], [0, 'recover']], $proof));
            self::assertTrue(Hash::check($proof['password'], $owner->fresh()->password));
            self::assertSame(0, $owner->tokens()->count());
            self::assertSame(0, DB::table('device_sessions')->where('user_id', $owner->id)->whereNull('revoked_at')->count());
            self::assertFalse(DB::table('password_reset_tokens')->where('email', $owner->email)->exists());
            self::assertNotNull(PersonalAccessToken::findToken($second['access_token']));

            // Competing old-password login and refresh may finish before reset
            // or be rejected afterwards, but neither may leave a surviving grant.
            $owner = $owner->fresh();
            $owner->forceFill(['two_factor_enabled' => false])->save();
            $active = $service->issue($owner, 'Synthetic recovery race family');
            $refreshId = PersonalAccessToken::findToken($active['refresh_token'])->id;
            $secondProof = ['email' => $owner->email, 'token' => $broker->createToken($owner),
                'password' => 'Synthetic-recovery-two!', 'password_confirmation' => 'Synthetic-recovery-two!',
                'old_password' => $proof['password']];
            $outcomes = $this->race($schema, (int) $owner->id,
                [[0, 'recover'], [$refreshId, 'rotate'], [0, 'legacy-login']], $secondProof);
            self::assertContains($outcomes, [
                ['denied', 'denied', 'recover'], ['denied', 'recover', 'rotate'],
                ['denied', 'legacy-login', 'recover'], ['legacy-login', 'recover', 'rotate'],
            ]);
            self::assertTrue(Hash::check($secondProof['password'], $owner->fresh()->password));
            self::assertSame(0, $owner->tokens()->count());
            self::assertSame(0, DB::table('device_sessions')->where('user_id', $owner->id)->whereNull('revoked_at')->count());
            self::assertFalse(DB::table('password_reset_tokens')->where('email', $owner->email)->exists());
            self::assertSame(in_array('rotate', $outcomes, true) ? 4 : 2,
                DB::table('device_credential_consumptions')->where('session_id', $active['session_id'])->count());
            self::assertNotNull(PersonalAccessToken::findToken($second['access_token']));
            self::assertNotNull(PersonalAccessToken::findToken($second['refresh_token']));
        } finally {
            DB::setDefaultConnection('pgsql');
            DB::purge('p5_session_probe');
            DB::purge('p5_session_test');
            DB::connection('pgsql')->statement('DROP SCHEMA "'.$schema.'" CASCADE');
        }
    }

    private function assertOwnerMutationLock(int $ownerId, int $otherId): void
    {
        // NO KEY UPDATE is compatible with ordinary FK KEY SHARE locks;
        // denial therefore checks the explicit mutation lock, not mere FK use.
        $peer = DB::connection('p5_session_probe');
        try {
            $peer->selectOne('SELECT id FROM users WHERE id = ? FOR NO KEY UPDATE NOWAIT', [$ownerId]);
            self::fail('Owner mutation lock was not retained.');
        } catch (QueryException $error) {
            self::assertSame('55P03', (string) $error->getCode());
        }
        self::assertSame($otherId, (int) $peer->selectOne(
            'SELECT id FROM users WHERE id = ? FOR NO KEY UPDATE NOWAIT', [$otherId])->id);
    }

    private function reject(callable $change): void
    {
        try {
            DB::transaction($change);
            self::fail('Database accepted invalid credential binding.');
        } catch (QueryException $error) {
            self::assertContains((string) $error->getCode(), ['23503', '23505', '23514']);
        }
    }

    private function race(string $schema, int $owner, array $commands, ?array $challengeProof = null): array
    {
        $lock = random_int(100000, 2000000000);
        $workers = [];
        $held = false;
        try {
            DB::select('SELECT pg_advisory_lock(?)', [$lock]);
            $held = true;
            foreach ($commands as [$id, $command]) {
                $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_device_session.php'), $schema,
                    (string) $lock, (string) $owner, (string) $id, $command], base_path(), [
                    'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
                    'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) config('database.connections.pgsql.host'),
                    'DB_PORT' => (string) config('database.connections.pgsql.port'),
                    'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
                    'DB_PASSWORD' => (string) config('database.connections.pgsql.password'), 'DB_URL' => false,
                    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
                ]);
                if ($challengeProof !== null) {
                    $worker->setInput(json_encode($challengeProof, JSON_THROW_ON_ERROR));
                }
                $worker->setTimeout(25);
                $workers[] = $worker;
                $worker->start();
                $ready = '';
                self::assertTrue($worker->waitUntil(static function ($type, $chunk) use (&$ready): bool {
                    $ready .= $chunk;
                    return str_contains($ready, "READY\n");
                }));
            }
            DB::select('SELECT pg_advisory_unlock(?)', [$lock]);
            $held = false;
            $results = [];
            foreach ($workers as $worker) {
                $worker->wait();
                self::assertTrue($worker->isSuccessful(), 'Independent session worker failed.');
                self::assertSame(1, preg_match('/RESULT=(rotate|revoke|complete|recover|legacy-login|denied)\b/', $worker->getOutput(), $match));
                $results[] = $match[1];
            }
            sort($results);
            return $results;
        } finally {
            if ($held) {
                DB::select('SELECT pg_advisory_unlock(?)', [$lock]);
            }
            foreach ($workers as $worker) {
                $worker->stop(1);
            }
        }
    }
}
