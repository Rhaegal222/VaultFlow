<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Accounting\CaptureConfirmationCommand;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\AI\CaptureDraftFields;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use App\Services\AI\CaptureDraftRegistry;
use App\Services\AI\CaptureDraftReview;
use App\Services\Auth\DeviceSessionService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\Process\Process;
use Tests\TestCase;
use Tests\Support\SyntheticPostgresDatabase;

/** Committed fixtures in a uniquely created, disposable PostgreSQL schema. */
final class CaptureConfirmationConcurrencyTest extends TestCase
{
    private function inSyntheticSchema(\Closure $scenario): void
    {
        SyntheticPostgresDatabase::run(fn () => $this->inSyntheticDatabaseSchema($scenario));
    }

    private function inSyntheticDatabaseSchema(\Closure $scenario): void
    {
        self::assertSame('testing', app()->environment());
        self::assertSame('pgsql', config('database.default'));
        self::assertSame(SyntheticPostgresDatabase::current(), config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        self::assertSame(SyntheticPostgresDatabase::current(), DB::selectOne('SELECT current_database() AS name')->name);
        self::assertSame(0, DB::transactionLevel());
        $original = config('database.connections.pgsql.search_path');
        self::assertSame('public', $original);
        $schema = 'p3_capture_race_'.bin2hex(random_bytes(12));
        self::assertMatchesRegularExpression('/^p3_capture_race_[0-9a-f]{24}$/D', $schema);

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
            self::assertSame(SyntheticPostgresDatabase::current(), DB::selectOne('SELECT current_database() AS name')->name);
            self::assertSame('public', DB::selectOne('SELECT current_schema() AS name')->name);
            DB::statement('DROP SCHEMA "'.$schema.'" CASCADE');
        }
    }

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $pair = app(DeviceSessionService::class)->issue($owner, 'Synthetic concurrent capture device');
        $bearer = $pair['access_token'];
        $owner->withAccessToken(PersonalAccessToken::findToken($bearer));
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic concurrent cash', 'type' => 'LIQUIDITY']);
        app(LedgerJournal::class)->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening,
            $asset->id, new MinorAmount(163, 'EUR', 2), '2024-04-01'));
        $fields = ['kind' => 'deposit', 'asset_id' => $asset->id, 'amount_minor' => '37',
            'currency' => 'EUR', 'scale' => 2, 'booked_on' => '2024-04-02'];
        $draft = app(CaptureDraftRegistry::class)->create($owner, CaptureDraftFields::fromFields($fields), true);
        app(CaptureDraftReview::class)->review($owner, $bearer, $draft['draft_id'], 1, $draft['payload_digest'], true);
        return [$owner, $bearer, $asset, $draft, $fields];
    }

    private function orderedRace(string $schema, User $owner, #[\SensitiveParameter] string $bearer,
        array $draft, array $fields, string $first, string $second): array
    {
        $gate = random_int(1000000000, 2000000000);
        $workers = [];
        $held = false;
        try {
            DB::select('SELECT pg_advisory_lock(?)', [$gate]);
            $held = true;
            foreach ([$first, $second] as $index => $action) {
                $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_capture_confirmation.php'), $schema],
                    base_path(), [
                        'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
                        'DB_DATABASE' => SyntheticPostgresDatabase::current(), 'VAULTFLOW_TEST_SCENARIO_DATABASE' => SyntheticPostgresDatabase::current(), 'DB_HOST' => (string) config('database.connections.pgsql.host'),
                        'DB_PORT' => (string) config('database.connections.pgsql.port'),
                        'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
                        'DB_PASSWORD' => (string) config('database.connections.pgsql.password'), 'DB_URL' => false,
                        'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
                    ]);
                $worker->setInput(json_encode(['owner_id' => $owner->id, 'bearer' => $bearer,
                    'draft_id' => $draft['draft_id'], 'digest' => $draft['payload_digest'], 'fields' => $fields,
                    'gate' => $index === 0 ? $gate : null, 'action' => $action], JSON_THROW_ON_ERROR));
                $worker->setTimeout(30);
                $workers[] = $worker;
                $worker->start();
                self::assertTrue($worker->waitUntil(static fn ($type, $output) =>
                    str_contains($output, $index === 0 ? 'LOCKED' : 'READY PID=')),
                    'Independent capture worker did not reach its barrier.');
            }

            $pids = [];
            foreach ($workers as $worker) {
                self::assertSame(1, preg_match('/READY PID=(\d+)/', $worker->getOutput(), $match));
                $pids[] = (int) $match[1];
            }
            self::assertNotSame($pids[0], $pids[1]);
            $deadline = microtime(true) + 8;
            do {
                $blocked = (bool) DB::selectOne(
                    'SELECT CAST(? AS integer) = ANY(pg_blocking_pids(CAST(? AS integer))) AS blocked',
                    [$pids[0], $pids[1]])->blocked;
                if ($blocked || ! $workers[1]->isRunning()) {
                    break;
                }
                usleep(20000);
            } while (microtime(true) < $deadline);
            self::assertTrue($blocked, 'Second process must actually wait on the first transaction.');
            DB::select('SELECT pg_advisory_unlock(?)', [$gate]);
            $held = false;

            $results = [];
            foreach ($workers as $worker) {
                $worker->wait();
                self::assertTrue($worker->isSuccessful(), 'Independent capture worker failed.');
                self::assertSame(1, preg_match('/RESULT=(\{[^\r\n]+\})/', $worker->getOutput(), $match));
                $results[] = json_decode($match[1], true, 16, JSON_THROW_ON_ERROR);
            }
            return $results;
        } finally {
            if ($held) {
                DB::select('SELECT pg_advisory_unlock(?)', [$gate]);
            }
            foreach ($workers as $worker) {
                $worker->stop(1);
            }
        }
    }

    private function assertJournal(User $owner, Asset $asset, array $draft, ?string $postingId): void
    {
        $expected = $postingId === null ? 0 : 1;
        self::assertSame($expected, DB::table('capture_confirmation_receipts')->where('user_id', $owner->id)->count());
        self::assertSame(1 + $expected, DB::table('ledger_postings')->where('user_id', $owner->id)->count());
        self::assertSame($expected === 1 ? 200 : 163, app(LedgerJournal::class)->balance($owner, $asset->id)->minor);
        if ($postingId !== null) {
            $this->assertDatabaseHas('capture_confirmation_receipts', ['user_id' => $owner->id,
                'draft_id' => $draft['draft_id'], 'revision' => 1, 'posting_id' => $postingId]);
            $this->assertDatabaseHas('ledger_postings', ['id' => $postingId, 'user_id' => $owner->id,
                'asset_id' => $asset->id, 'delta_minor' => 37, 'provenance' => 'manual_declared']);
        }
        $this->assertDatabaseCount('ledger_posting_sources', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    private function assertOldConfirmationDenied(User $owner, #[\SensitiveParameter] string $bearer, array $draft): void
    {
        try {
            app(LedgerJournal::class)->confirmCapture($owner, $bearer,
                new CaptureConfirmationCommand($draft['draft_id'], 1, $draft['payload_digest'], true));
            self::fail('Obsolete or revoked capture confirmation accepted.');
        } catch (ValidationException|AuthenticationException) {
            self::assertTrue(true);
        }
    }

    public function test_two_confirmations_wait_and_commit_one_posting_and_receipt(): void
    {
        $this->inSyntheticSchema(function (string $schema): void {
            [$owner, $bearer, $asset, $draft, $fields] = $this->fixture();
            $results = $this->orderedRace($schema, $owner, $bearer, $draft, $fields, 'confirm', 'confirm');
            self::assertSame(['ok', 'ok'], array_column($results, 'outcome'));
            self::assertSame([false, true], array_column($results, 'replayed'));
            self::assertSame($results[0]['posting_id'], $results[1]['posting_id']);
            $this->assertJournal($owner, $asset, $draft, $results[0]['posting_id']);
        });
    }

    public function test_confirmation_and_consent_revocation_both_commit_orders(): void
    {
        $this->inSyntheticSchema(function (string $schema): void {
            foreach ([true, false] as $confirmFirst) {
                [$owner, $bearer, $asset, $draft, $fields] = $this->fixture();
                $results = $this->orderedRace($schema, $owner, $bearer, $draft, $fields,
                    $confirmFirst ? 'confirm' : 'revoke', $confirmFirst ? 'revoke' : 'confirm');
                self::assertSame(['ok', $confirmFirst ? 'ok' : 'rejected'], array_column($results, 'outcome'));
                $this->assertDatabaseHas('capture_draft_review_events', ['draft_id' => $draft['draft_id'],
                    'revision' => 1, 'kind' => 'consent_revoked', 'payload_digest' => $draft['payload_digest']]);
                $this->assertOldConfirmationDenied($owner, $bearer, $draft);
                $this->assertJournal($owner, $asset, $draft, $confirmFirst ? $results[0]['posting_id'] : null);
            }
        });
    }

    public function test_confirmation_and_revision_both_commit_orders(): void
    {
        $this->inSyntheticSchema(function (string $schema): void {
            foreach ([true, false] as $confirmFirst) {
                [$owner, $bearer, $asset, $draft, $fields] = $this->fixture();
                $fields['amount_minor'] = '41';
                $results = $this->orderedRace($schema, $owner, $bearer, $draft, $fields,
                    $confirmFirst ? 'confirm' : 'revise', $confirmFirst ? 'revise' : 'confirm');
                self::assertSame(['ok', $confirmFirst ? 'ok' : 'rejected'], array_column($results, 'outcome'));
                self::assertSame(2, (int) DB::table('capture_draft_revisions')->where('draft_id', $draft['draft_id'])->max('revision'));
                $this->assertOldConfirmationDenied($owner, $bearer, $draft);
                $this->assertJournal($owner, $asset, $draft, $confirmFirst ? $results[0]['posting_id'] : null);
            }
        });
    }
}
