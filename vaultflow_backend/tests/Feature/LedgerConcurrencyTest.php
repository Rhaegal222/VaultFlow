<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class LedgerConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    /** @param list<array{0:string,1:array}> $commands */
    private function race(User $owner, array $commands): array
    {
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        $lock = random_int(100000, 2000000000);
        $workers = [];
        $held = false;
        try {
            DB::select('SELECT pg_advisory_lock(?)', [$lock]);
            $held = true;
            foreach ($commands as [$command, $args]) {
                $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_ledger.php'),
                    (string) $owner->id, (string) $lock, $command, json_encode($args, JSON_THROW_ON_ERROR)], base_path(), [
                    'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
                    'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) config('database.connections.pgsql.host'),
                    'DB_PORT' => (string) config('database.connections.pgsql.port'),
                    'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
                    'DB_PASSWORD' => (string) config('database.connections.pgsql.password'), 'DB_URL' => false,
                    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
                ]);
                $worker->setTimeout(25);
                $workers[] = $worker;
                $worker->start();
                $this->assertTrue($worker->waitUntil(static fn ($type, $output) => str_contains($output, 'READY')));
            }
            DB::select('SELECT pg_advisory_unlock(?)', [$lock]);
            $held = false;
            $results = [];
            foreach ($workers as $worker) {
                $worker->wait();
                $this->assertTrue($worker->isSuccessful(), 'Independent ledger worker failed.');
                $this->assertSame(1, preg_match('/RESULT=(\{[^\r\n]+\})/', $worker->getOutput(), $match));
                $results[] = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
            }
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

    private function outcomes(array $results): array
    {
        $outcomes = array_column($results, 'outcome');
        sort($outcomes);
        return $outcomes;
    }


    public function test_same_command_replay_and_competing_set_and_reversal_across_processes(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        $this->assertEmpty(config('database.connections.pgsql.url'));
        try {
            $owner = User::factory()->create();
            $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic race account', 'type' => 'LIQUIDITY']);
            $journal = app(LedgerJournal::class);
            $journal->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening, $asset->id, new MinorAmount(43, 'EUR', 2), '2025-01-01'));
            $args = ['deposit', 'deposit', $asset->id, 17, null];
            $posted = $this->race($owner, [['post', $args], ['post', $args]]);
            $this->assertSame(['ok', 'ok'], $this->outcomes($posted));
            $this->assertSame($posted[0]['id'], $posted[1]['id']);
            $this->assertNotSame($posted[0]['replayed'], $posted[1]['replayed']);
            $this->assertSame(60, $journal->balance($owner, $asset->id)->minor);

            $sets = $this->race($owner, [
                ['post', ['set-a', 'set', $asset->id, 71, 60]],
                ['post', ['set-b', 'set', $asset->id, 79, 60]],
            ]);
            $this->assertSame(['ok', 'rejected'], $this->outcomes($sets));
            $before = $journal->balance($owner, $asset->id)->minor;
            $this->assertContains($before, [71, 79]);

            $reversals = $this->race($owner, [
                ['reverse', [$posted[0]['id'], 'reverse-a']],
                ['reverse', [$posted[0]['id'], 'reverse-b']],
            ]);
            $this->assertSame(['ok', 'rejected'], $this->outcomes($reversals));
            $this->assertSame($before - 17, $journal->balance($owner, $asset->id)->minor);
            $this->assertDatabaseCount('ledger_postings', 4);
        } finally {
            // Only committed synthetic rows in the isolated test database.
            // Production rollback remains guarded and no trigger is disabled.
            DB::statement('TRUNCATE TABLE ledger_refund_reaffirmations, ledger_refund_links, ledger_classification_revisions, ledger_period_verifications, ledger_period_closures, ledger_posting_sources, ledger_postings, ledger_accounts');
        }
    }

    public function test_close_and_post_share_the_owner_lock_across_processes(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        $this->assertEmpty(config('database.connections.pgsql.url'));
        try {
            $owner = User::factory()->create();
            $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic period race', 'type' => 'LIQUIDITY']);
            $journal = app(LedgerJournal::class);
            $journal->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening, $asset->id, new MinorAmount(43, 'EUR', 2), '2025-01-01'));
            $results = $this->race($owner, [['close', [$asset->id]], ['post', ['deposit', 'deposit', $asset->id, 17, null]]]);
            $this->assertSame('ok', $results[0]['outcome']);
            $this->assertContains($results[1]['outcome'], ['ok', 'rejected']);
            $snapshot = app(\App\Services\Accounting\AccountingPeriodService::class)->snapshot($owner, $asset->id, '2025-01');
            $expected = $results[1]['outcome'] === 'ok' ? 60 : 43;
            $this->assertSame($expected, $snapshot['closing_minor']);
            $this->assertSame($expected, $journal->balance($owner, $asset->id)->minor);
            $this->assertDatabaseCount('ledger_period_closures', 1);
        } finally {
            DB::statement('TRUNCATE TABLE ledger_refund_reaffirmations, ledger_refund_links, ledger_classification_revisions, ledger_period_verifications, ledger_period_closures, ledger_posting_sources, ledger_postings, ledger_accounts');
        }
    }
}
