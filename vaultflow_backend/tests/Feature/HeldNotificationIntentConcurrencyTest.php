<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Alerts\AlertNotificationConsentJournal;
use App\Services\Alerts\HeldNotificationIntentJournal;
use App\Services\Auth\DeviceSessionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Hash;
use Illuminate\Auth\Passwords\PasswordBrokerManager;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\Process\Process;
use Tests\Support\SyntheticHeldAlert;
use Tests\TestCase;

final class HeldNotificationIntentConcurrencyTest extends TestCase
{
    public function test_ordered_committed_consent_and_revocation_races(): void
    {
        self::assertTrue(app()->environment('testing'));
        self::assertSame('pgsql', config('database.default'));
        self::assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $schema = 'p5_alert_race_'.bin2hex(random_bytes(8));
        DB::connection('pgsql')->statement('CREATE SCHEMA "'.$schema.'"');
        $workers = [];
        $previousSession = config('session');
        try {
            config(['database.connections.p5_alert_race' => array_replace(config('database.connections.pgsql'), ['search_path' => $schema])]);
            DB::setDefaultConnection('p5_alert_race');
            self::assertSame($schema, DB::selectOne('SELECT current_schema() AS name')->name);
            foreach ([
                '0001_01_01_000000_create_users_table.php',
                '2025_12_28_133219_create_personal_access_tokens_table.php',
                '2026_11_30_010000_create_device_sessions.php',
                '2026_11_30_010100_bind_device_credential_integrity.php',
                '2026_11_30_010200_guard_device_session_transitions.php',
                '2026_11_30_010300_create_device_credential_consumptions.php',
                '2026_11_30_233700_create_alert_observation_and_held_outbox.php',
                '2026_11_30_233800_create_alert_incident_journal.php',
                '2026_11_30_233900_create_alert_notification_consent_journal.php',
                '2026_11_30_234000_create_held_notification_intents.php',
                '2026_11_30_234500_guard_alert_history_deletion.php',
                '2026_11_30_235000_bind_alert_event_consent.php',
            ] as $file) {
                (require database_path('migrations/'.$file))->up();
            }
            DB::statement('ALTER TABLE users ADD COLUMN two_factor_enabled boolean NOT NULL DEFAULT false');
            config(['session.driver' => 'database', 'session.connection' => null, 'session.table' => 'sessions']);

            // An already prepared intent must be suppressed by a later committed
            // opt-out or family revocation, with the other owner unaffected.
            [$other, $otherPair] = $this->owner('other');
            $journal = app(HeldNotificationIntentJournal::class);
            $otherIntent = DB::transaction(fn () => $journal->prepareLocked($other,
                $otherPair['access_token'], SyntheticHeldAlert::open($other)));
            foreach (['opt-out', 'device-opt-out', 'revoke', 'rotate', 'recover'] as $command) {
                [$owner, $pair] = $this->owner('first-'.$command);
                $proof = $command === 'recover' ? $this->recoveryProof($owner) : null;
                DB::transaction(function () use ($owner, $pair, $journal, $command, $schema, $proof, &$workers, &$intent, &$worker): void {
                    $intent = $journal->prepareLocked($owner, $pair['access_token'], SyntheticHeldAlert::open($owner));
                    self::assertFalse($intent['notification_authority']);
                    [$worker, $pid] = $this->start($schema, $owner, $pair, $command, $workers, null, $proof);
                    $this->assertBlockedByParent($pid);
                });
                $this->finish($worker, $command);
                if ($command === 'recover') {
                    self::assertTrue(Hash::check($proof['password'], $owner->fresh()->password));
                    self::assertFalse(DB::table('password_reset_tokens')->where('email', $owner->email)->exists());
                }
                self::assertSame('suppressed', $journal->inspect($owner, $intent['intent_id'])['status']);
                self::assertSame(1, DB::table('alert_held_delivery_intents')->where('user_id', $owner->id)->count());
                self::assertSame('held_pending_evidence', $journal->inspect($other, $otherIntent['intent_id'])['status']);
            }

            // Reverse ordering: the worker observes a stale authenticated token
            // before the parent commits; it must recheck after the actual lock wait.
            foreach (['opt-out' => 'held-denied', 'device-opt-out' => 'held-denied',
                'revoke' => 'auth-denied', 'rotate' => 'auth-denied', 'recover' => 'auth-denied'] as $command => $expected) {
                [$owner, $pair] = $this->owner('reverse-'.$command);
                $proof = $command === 'recover' ? $this->recoveryProof($owner) : null;
                DB::transaction(function () use ($owner, $pair, $schema, $command, $proof, &$workers, &$worker): void {
                    if (in_array($command, ['opt-out', 'device-opt-out'], true)) {
                        app(AlertNotificationConsentJournal::class)->record($owner, $pair['access_token'],
                            $command === 'opt-out' ? 'owner' : 'device', false);
                    } elseif ($command === 'rotate') {
                        app(DeviceSessionService::class)->rotate($owner->withAccessToken(
                            PersonalAccessToken::findToken($pair['refresh_token'])));
                    } elseif ($command === 'recover') {
                        self::assertSame(Password::PASSWORD_RESET, app(DeviceSessionService::class)->recoverPassword($proof));
                    } else {
                        app(DeviceSessionService::class)->revokeCurrentFamily($owner);
                    }
                    [$worker, $pid] = $this->start($schema, $owner, $pair, 'open', $workers);
                    $this->assertBlockedByParent($pid);
                });
                $this->finish($worker, $expected);
                self::assertSame(0, DB::table('alert_held_delivery_intents')->where('user_id', $owner->id)->count());
                self::assertSame(1, DB::table('alert_held_outbox')->where('user_id', $owner->id)->count());
                self::assertSame('held_pending_evidence', $journal->inspect($other, $otherIntent['intent_id'])['status']);
            }

            // Rollback of a prepared event must not leave an orphan receipt,
            // intent or opening; a waiting independent opt-out may then commit.
            [$owner, $pair] = $this->owner('rollback-open');
            DB::beginTransaction();
            try {
                $rolled = $journal->prepareLocked($owner, $pair['access_token'], SyntheticHeldAlert::open($owner));
                [$worker, $pid] = $this->start($schema, $owner, $pair, 'opt-out', $workers);
                $this->assertBlockedByParent($pid);
            } finally {
                DB::rollBack();
            }
            $this->finish($worker, 'opt-out');
            foreach (['alert_observation_receipts', 'alert_incident_evaluations', 'alert_held_outbox', 'alert_held_delivery_intents'] as $table) {
                self::assertSame(0, DB::table($table)->where('user_id', $owner->id)->count());
            }
            self::assertSame('unavailable', $journal->inspect($owner, $rolled['intent_id'])['status']);

            // A rolled-back password reset must not revoke the waiting bearer
            // or consume its proof; the worker may prepare only after rollback.
            [$owner, $pair] = $this->owner('rollback-recovery');
            $proof = $this->recoveryProof($owner);
            $oldHash = $owner->password;
            DB::beginTransaction();
            try {
                self::assertSame(Password::PASSWORD_RESET, app(DeviceSessionService::class)->recoverPassword($proof));
                [$worker, $pid] = $this->start($schema, $owner, $pair, 'open', $workers);
                $this->assertBlockedByParent($pid);
            } finally {
                DB::rollBack();
            }
            $this->finish($worker, 'held');
            self::assertSame($oldHash, $owner->fresh()->password);
            self::assertTrue(DB::table('password_reset_tokens')->where('email', $owner->email)->exists());
            self::assertSame(0, DB::table('device_credential_consumptions')->where('session_id', $pair['session_id'])->count());
            $heldId = DB::table('alert_held_delivery_intents')->where('user_id', $owner->id)->sole()->id;
            self::assertSame('held_pending_evidence', $journal->inspect($owner, $heldId)['status']);
            self::assertSame('held_pending_evidence', $journal->inspect($other, $otherIntent['intent_id'])['status']);

            // A committed event cannot be attached in a fresh process even if
            // both consents are still current.
            [$owner, $pair] = $this->owner('late');
            $event = DB::transaction(fn () => SyntheticHeldAlert::open($owner));
            [$worker] = $this->start($schema, $owner, $pair, 'attach', $workers, $event);
            $this->finish($worker, 'held-denied');
            self::assertSame(0, DB::table('alert_held_delivery_intents')->where('user_id', $owner->id)->count());
            self::assertSame(1, DB::table('alert_held_outbox')->where('user_id', $owner->id)->count());
        } finally {
            foreach ($workers as $worker) {
                $worker->stop(1);
            }
            config(['session' => $previousSession]);
            DB::setDefaultConnection('pgsql');
            DB::purge('p5_alert_race');
            DB::connection('pgsql')->statement('DROP SCHEMA "'.$schema.'" CASCADE');
        }
    }

    private function owner(string $label): array
    {
        $owner = User::create(['name' => 'Synthetic '.$label, 'email' => $label.'@example.test', 'password' => 'synthetic-only']);
        $pair = app(DeviceSessionService::class)->issue($owner, 'Synthetic alert device');
        $owner->withAccessToken(PersonalAccessToken::findToken($pair['access_token']));
        $consents = app(AlertNotificationConsentJournal::class);
        $consents->record($owner, $pair['access_token'], 'owner', true);
        $consents->record($owner, $pair['access_token'], 'device', true);
        return [$owner, $pair];
    }

    private function recoveryProof(User $owner): array
    {
        return ['email' => $owner->email, 'token' => (new PasswordBrokerManager(app()))->broker('users')->createToken($owner),
            'password' => 'Synthetic-new-2040!', 'password_confirmation' => 'Synthetic-new-2040!'];
    }

    private function start(string $schema, User $owner, array $pair, string $command, array &$workers, ?string $event = null, ?array $proof = null): array
    {
        $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_held_alert.php'), $schema,
            (string) $owner->id, $command], base_path(), [
            'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
            'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) config('database.connections.pgsql.host'),
            'DB_PORT' => (string) config('database.connections.pgsql.port'),
            'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
            'DB_PASSWORD' => (string) config('database.connections.pgsql.password'), 'DB_URL' => false,
            'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
        ]);
        $worker->setInput(json_encode(['bearer' => $pair[$command === 'rotate' ? 'refresh_token' : 'access_token'],
            'event' => $event, 'recovery' => $proof], JSON_THROW_ON_ERROR));
        $worker->setTimeout(25);
        $workers[] = $worker;
        $worker->start();
        $ready = '';
        self::assertTrue($worker->waitUntil(static function ($type, $chunk) use (&$ready): bool {
            $ready .= $chunk;
            return preg_match('/READY=([0-9]+)\n/', $ready) === 1;
        }));
        self::assertSame(1, preg_match('/READY=([0-9]+)\n/', $ready, $match));
        $pid = (int) $match[1];
        self::assertNotSame((int) DB::selectOne('SELECT pg_backend_pid() AS pid')->pid, $pid);
        return [$worker, $pid];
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
        self::assertSame(1, preg_match('/RESULT=([a-z-]+)\n/', $worker->getOutput(), $match));
        self::assertSame($expected, $match[1]);
    }
}
