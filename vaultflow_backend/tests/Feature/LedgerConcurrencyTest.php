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
            $this->clearSyntheticLedger();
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
            $this->clearSyntheticLedger();
        }
    }

    public function test_economic_revision_competition_and_exact_replay_across_processes(): void
    {
        $this->assertIsolatedDatabase();
        $owner = User::factory()->create();
        try {
            $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic classification account', 'type' => 'LIQUIDITY']);
            $journal = app(LedgerJournal::class);
            $journal->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening, $asset->id, new MinorAmount(87, 'EUR', 2), '2025-01-01'));
            $posting = $journal->post($owner, new ManualLedgerCommand('debit', LedgerOperation::Withdrawal, $asset->id, new MinorAmount(23, 'EUR', 2), '2025-01-02'));
            $args = [$posting->postingId, 0, 'classify-first', 'expense'];
            $replays = $this->race($owner, [['classify', $args], ['classify', $args]]);
            $this->assertSame(['ok', 'ok'], $this->outcomes($replays));
            $this->assertSame($replays[0]['id'], $replays[1]['id']);
            $this->assertNotSame($replays[0]['replayed'], $replays[1]['replayed']);
            $compete = $this->race($owner, [
                ['classify', [$posting->postingId, 1, 'classify-a', 'expense']],
                ['classify', [$posting->postingId, 1, 'classify-b', 'unclassified']],
            ]);
            $this->assertSame(['ok', 'rejected'], $this->outcomes($compete));
            $registry = app(\App\Services\Accounting\EconomicClassificationRegistry::class);
            $current = $registry->current($owner, $posting->postingId);
            $this->assertSame(2, $current['version']);
            $this->assertSame($compete[0]['outcome'] === 'ok' ? 'expense' : 'unclassified', $current['accepted']['economic_kind']);
            $this->assertDatabaseCount('ledger_classification_revisions', 2);
            $this->assertSame(64, $journal->balance($owner, $asset->id)->minor);
            $this->assertDatabaseCount('ledger_postings', 2);
            $closed = $this->race($owner, [
                ['close', [$asset->id]],
                ['classify', [$posting->postingId, 2, 'classify-final', 'expense']],
            ]);
            $this->assertSame('ok', $closed[0]['outcome']);
            $this->assertContains($closed[1]['outcome'], ['ok', 'rejected']);
            $this->assertSame($closed[1]['outcome'] === 'ok' ? 3 : 2, $registry->current($owner, $posting->postingId)['version']);
            $this->assertSame(64, app(\App\Services\Accounting\AccountingPeriodService::class)->snapshot($owner, $asset->id, '2025-01')['closing_minor']);
        } finally {
            $this->clearSyntheticLedger();
            $owner->delete();
        }
    }

    public function test_refund_cap_reaffirmation_and_closure_are_serialized_across_processes(): void
    {
        $this->assertIsolatedDatabase();
        $owner = User::factory()->create();
        try {
            $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic competing refund account', 'type' => 'LIQUIDITY']);
            $text = "Trade Republic\nStatement\nPeriod: 2025-01-01 - 2025-01-31\nCurrency: EUR\nOpening balance: 8.67\nClosing balance: 8.74\nTotal credits: 2.64\nTotal debits: 2.57\n2025-01-03|card_payment|Synthetic purchase|-2.57|6.10||\n2025-01-08|refund|Synthetic return A|1.43|7.53||\n2025-01-19|refund|Synthetic return B|1.21|8.74||";
            $document = app(\App\Services\Documents\DocumentIngestionService::class)->ingest($owner,
                \Illuminate\Http\UploadedFile::fake()->createWithContent('race-refunds.txt', $text));
            app(\App\Services\Documents\DocumentProcessingService::class)->process($owner, $document->id);
            app(\App\Services\Documents\DocumentReviewService::class)->decide($owner, $document->id, 1, 'confirm');
            $import = app(\App\Services\Reconciliation\StatementImportApplication::class)->import($owner, $document->id, 1, $asset->id);
            $journal = app(LedgerJournal::class);
            $journal->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening, $asset->id, new MinorAmount(867, 'EUR', 2), '2025-01-01'));
            $ids = [];
            foreach (DB::table('statement_import_rows')->where('statement_import_id', $import->id)->orderBy('booking_date')->pluck('id') as $i => $row) {
                $ids[] = app(\App\Contracts\Reconciliation\FinancialPostingPort::class)
                    ->post($journal->prepareStatementMovement($owner, $row, 'post-'.$i))->postingId;
            }
            $registry = app(\App\Services\Accounting\EconomicClassificationRegistry::class);
            $initial = $registry->manual($owner, $ids[0], 0, 'classify', 'expense', 'Synthetic decision');
            $argsA = [$asset->id, $ids[1], $ids[0], $initial['id'], 'link-a'];
            $argsB = [$asset->id, $ids[2], $ids[0], $initial['id'], 'link-b'];
            $links = $this->race($owner, [['refund-link', $argsA], ['refund-link', $argsB]]);
            $this->assertSame(['ok', 'rejected'], $this->outcomes($links));
            $winner = $links[0]['outcome'] === 'ok' ? 0 : 1;
            $link = $links[$winner]['id'];
            $same = $winner === 0 ? $argsA : $argsB;
            $replay = $this->race($owner, [['refund-link', $same], ['refund-link', $same]]);
            $this->assertSame(['ok', 'ok'], $this->outcomes($replay));
            foreach ($replay as $receipt) {
                $this->assertSame($link, $receipt['id']);
                $this->assertTrue($receipt['replayed']);
            }
            $this->assertDatabaseCount('ledger_refund_links', 1);
            $this->assertSame($ids[$winner + 1], DB::table('ledger_refund_links')->where('id', $link)->value('refund_id'));
            $next = $registry->manual($owner, $ids[0], 1, 'new-classification', 'expense', 'Synthetic decision');
            $args = [$asset->id, $link, 0, $next['id'], 'review'];
            $reviews = $this->race($owner, [['refund-reaffirm', $args], ['refund-reaffirm', $args]]);
            $this->assertSame(['ok', 'ok'], $this->outcomes($reviews));
            $this->assertSame($reviews[0]['id'], $reviews[1]['id']);
            $this->assertNotSame($reviews[0]['replayed'], $reviews[1]['replayed']);
            $this->assertDatabaseCount('ledger_refund_reaffirmations', 1);
            $latest = $registry->manual($owner, $ids[0], 2, 'newest-classification', 'expense', 'Synthetic decision');
            $close = $this->race($owner, [
                ['close', [$asset->id]],
                ['refund-reaffirm', [$asset->id, $link, 1, $latest['id'], 'review-next']],
            ]);
            $this->assertSame('ok', $close[0]['outcome']);
            $this->assertContains($close[1]['outcome'], ['ok', 'rejected']);
            $this->assertDatabaseCount('ledger_refund_reaffirmations', $close[1]['outcome'] === 'ok' ? 2 : 1);
            $flow = app(\App\Services\Accounting\CashFlowClassificationService::class)->forAccount(
                $owner, $asset->id, new \App\Data\Reconciliation\DateRange('2025-01-01', '2025-01-31'));
            $buckets = $flow['denominations'][0]['buckets'];
            $kind = $close[1]['outcome'] === 'ok' ? 'accepted_documentary_refund' : 'review_required_posted';
            $this->assertSame($winner === 0 ? '143' : '121', $buckets[$kind]['credits_minor']);
            $this->assertSame($winner === 0 ? '121' : '143', $buckets['refund_unallocated']['credits_minor']);
            $this->assertSame(874, $journal->balance($owner, $asset->id)->minor);
            $this->assertSame(874, app(\App\Services\Accounting\AccountingPeriodService::class)->snapshot($owner, $asset->id, '2025-01')['closing_minor']);
            $this->assertDatabaseCount('ledger_postings', 4);
            $this->assertDatabaseCount('ledger_posting_sources', 3);
            $this->assertDatabaseCount('ledger_refund_links', 1);
            $this->assertDatabaseCount('transactions', 0);
        } finally {
            $this->clearSyntheticLedger();
            // The test commits actual staging evidence; remove this synthetic owner only
            // after clearing its isolated test journal, before guarded migration rollback.
            $owner->delete();
        }
    }

    private function assertIsolatedDatabase(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        $this->assertEmpty(config('database.connections.pgsql.url'));
    }

    private function clearSyntheticLedger(): void
    {
        $this->assertIsolatedDatabase();
        // These pre-capture tests commit synthetic ordinary journal rows. The
        // new receipt FK prevents the old isolated fixture cleanup. Exercise the
        // guarded empty-schema rollback/rebuild rather than disable any trigger
        // or truncate a receipt table. A nonempty receipt or reserved key fails.
        $this->assertDatabaseCount('capture_confirmation_receipts', 0);
        $migration = require database_path('migrations/2026_11_30_233200_create_capture_confirmation_receipts.php');
        $this->assertDatabaseCount('manual_ingress_receipts', 0);
        $manual = require database_path('migrations/2026_11_30_233300_create_manual_ingress_receipts.php');
        // Fund configuration now references enrolled ledger accounts. It
        // must be empty in these unrelated committed synthetic scenarios.
        // Rebuild using its guarded migration, never truncate or bypass it.
        $this->assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $this->assertDatabaseCount('fund_configuration_versions', 0);
        $fund = require database_path('migrations/2026_12_01_000100_create_fund_configuration_versions.php');
        $this->assertDatabaseCount('fund_allocation_periods', 0);
        $this->assertDatabaseCount('fund_allocation_declarations', 0);
        $allocation = require database_path('migrations/2026_12_01_000200_create_fund_allocation_declarations.php');
        DB::transaction(function () use ($migration, $manual, $fund, $allocation): void {
            $allocation->down();
            $fund->down();
            $manual->down();
            $migration->down();
            DB::statement('TRUNCATE TABLE ledger_refund_reaffirmations, ledger_refund_links, ledger_classification_revisions, ledger_period_verifications, ledger_period_closures, ledger_posting_sources, ledger_postings, ledger_accounts');
            $migration->up();
            $manual->up();
            $fund->up();
            $allocation->up();
        });
        $this->assertDatabaseCount('fund_allocation_periods', 0);
        $this->assertDatabaseCount('fund_allocation_declarations', 0);
        $this->assertSame(6, (int) DB::selectOne("SELECT COUNT(*) AS count FROM pg_trigger WHERE tgrelid IN ('fund_allocation_periods'::regclass, 'fund_allocation_declarations'::regclass) AND NOT tgisinternal AND tgenabled = 'O'")->count);
        $this->assertDatabaseCount('capture_confirmation_receipts', 0);
        $this->assertDatabaseCount('manual_ingress_receipts', 0);
        $this->assertDatabaseCount('fund_configuration_versions', 0);
        $triggers = DB::select("SELECT tgname FROM pg_trigger
            WHERE tgrelid = 'fund_configuration_versions'::regclass
                AND NOT tgisinternal AND tgenabled = 'O' ORDER BY tgname");
        self::assertSame(['p3_fund_configuration_guard', 'p3_fund_configuration_immutable',
            'p3_fund_configuration_no_truncate'], array_column($triggers, 'tgname'));
        $foreignKeys = DB::select("SELECT confrelid::regclass::text AS target FROM pg_constraint
            WHERE conrelid = 'fund_configuration_versions'::regclass AND contype = 'f' ORDER BY target");
        self::assertSame(['ledger_accounts', 'ledger_accounts', 'users'], array_column($foreignKeys, 'target'));
    }
}
