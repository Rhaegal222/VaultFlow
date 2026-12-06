<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\HeldRevisionConsumption;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\ReviewedSalaryPayrollLink;
use App\Services\Reconciliation\SalaryObligationRegistry;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StatementRevisionReview;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/** Real independent PostgreSQL sessions; committed fixture has no ledger enrollment/postings. */
final class VerifiedRevisionConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_verified_consumption_and_statement_reprocess_both_lock_schedules(): void
    {
        $this->requireJointProducer();
        foreach ([true, false] as $consumerFirst) {
            $owner = User::factory()->create();
            try {
                $f = $this->fixture($owner);
                $consume = ['consume', [$f['current'], $f['extraction'], $f['scope']['graph_fingerprint'], $f['scope']['accounting_state_digest']]];
                $reprocess = ['statement', [$f['document'], 2, $f['asset']]];
                $results = $consumerFirst
                    ? $this->orderedRace($owner, $consume, $reprocess)
                    : $this->orderedRace($owner, $reprocess, $consume);
                self::assertSame(['ok', $consumerFirst ? 'ok' : 'rejected'], array_column($results, 'outcome'));
                if ($consumerFirst) {
                    $this->assertConsumed($f, $results[0]);
                }
                try {
                    app(HeldRevisionConsumption::class)->inspectVerified($owner, ...$consume[1]);
                    self::fail('Superseded statement pin accepted.');
                } catch (ValidationException) {
                    self::assertSame(3, (int) DB::table('financial_documents')->where('id', $f['document'])->value('revision'));
                }
                $this->assertDatabaseCount('statement_revision_reviews', 1);
                $this->assertNoAccountingWrites();
            } finally {
                User::query()->whereKey($owner->id)->delete();
            }
        }
    }

    public function test_verified_consumption_and_unrelated_payroll_relink_both_lock_schedules(): void
    {
        $this->requireJointProducer();
        foreach ([true, false] as $consumerFirst) {
            $owner = User::factory()->create();
            try {
                $f = $this->fixture($owner);
                $consume = ['consume', [$f['current'], $f['extraction'], $f['scope']['graph_fingerprint'], $f['scope']['accounting_state_digest']]];
                $relink = ['payroll', [$f['payroll'], 1, $f['obligation'], 1]];
                $results = $consumerFirst
                    ? $this->orderedRace($owner, $consume, $relink)
                    : $this->orderedRace($owner, $relink, $consume);
                self::assertSame(['ok', 'ok'], array_column($results, 'outcome'));
                $this->assertConsumed($f, $results[$consumerFirst ? 0 : 1]);
                $after = app(HeldRevisionConsumption::class)->inspectVerified($owner, ...$consume[1]);
                self::assertSame($f['scope']['graph_fingerprint'], $after['graph_fingerprint']);
                self::assertSame(2, app(ReviewedSalaryPayrollLink::class)->current($owner, $f['obligation'])['version']);
                $this->assertDatabaseCount('salary_payroll_links', 2);
                $this->assertDatabaseCount('statement_revision_reviews', 1);
                $this->assertNoAccountingWrites();
            } finally {
                User::query()->whereKey($owner->id)->delete();
            }
        }
    }

    public function test_verified_consumption_rejects_scope_expansion_while_waiting_for_owner(): void
    {
        $this->requireJointProducer();
        $owner = User::factory()->create();
        try {
            $f = $this->fixture($owner);
            $salary = app(SalaryObligationRegistry::class);
            $employment = (string) Str::uuid();
            $salary->declareEmployment($owner, $employment, (string) Str::uuid());
            $obligation = $salary->record($owner, $employment, '2022-06', 'regular',
                427, null, '2022-06-01', 0, 'Synthetic new payroll obligation');
            Sanctum::actingAs($owner, ['*']);
            $newPayroll = $this->postJson('/api/v1/payslips', ['text' => "Busta paga\nCompetenza: 06/2022\nDatore di lavoro: Synthetic Other Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 7,69\nNetto a pagare: 4,27"])->assertStatus(202)->json('data.id');
            $this->postJson('/api/v1/documents/'.$newPayroll.'/process')->assertOk();
            $this->postJson('/api/v1/documents/'.$newPayroll.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
            $consume = ['consume', [$f['current'], $f['extraction'], $f['scope']['graph_fingerprint'], $f['scope']['accounting_state_digest']]];
            $link = ['link', [$obligation['obligation_id'], $newPayroll, 1, 0, 'EUR', 'Synthetic new payroll association']];

            // The new association remains uncommitted while the consumer reads
            // and locks the old union, then actually waits on the owner's row.
            $results = $this->orderedRace($owner, $link, $consume);
            self::assertSame(['ok', 'rejected'], array_column($results, 'outcome'));
            self::assertSame(['financial_documents', 'users'], array_column($results[1]['locks'], 'table'));
            self::assertSame($f['docs'], $results[1]['locks'][0]['ids']);
            self::assertSame(2, $results[1]['scope_reads']);

            // No lock-scope expansion after owner acquisition; a new request
            // can read the enlarged union, with the same statement fingerprint.
            $after = app(HeldRevisionConsumption::class)->inspectVerified($owner, ...$consume[1]);
            self::assertSame($f['scope']['scope_digest'], $after['scope_digest']);
            self::assertSame($f['scope']['graph_fingerprint'], $after['graph_fingerprint']);
            self::assertSame([], $after['consumed_sources']);
            self::assertFalse($after['activation_authority']);
            $this->assertDatabaseCount('salary_payroll_links', 2);
            $this->assertDatabaseCount('statement_revision_reviews', 1);
            $this->assertNoAccountingWrites();
        } finally {
            User::query()->whereKey($owner->id)->delete();
        }
    }

    private function requireJointProducer(): void
    {
        self::assertTrue(method_exists(StatementRevisionReview::class, 'withVerifiedConsumptionScope'),
            'The integrated P2/P3 producer callback is a mandatory gate.');
        self::assertSame('pgsql', config('database.default'));
        self::assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
    }

    private function fixture(User $owner): array
    {
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic held account', 'type' => 'LIQUIDITY']);
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/08/2022 - 31/08/2022\nValuta: EUR\nSaldo iniziale: 8,71\nSaldo finale: 6,34\nTotale entrate: 0,00\nTotale uscite: 2,37\n09/08/2022|09/08/2022|Synthetic movement|2,37|";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('held.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $prior = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
        $old = DB::table('statement_import_rows')->where('statement_import_id', $prior->id)->value('id');
        DB::table('financial_documents')->where('id', $doc->id)->update(['status' => 'pending']);
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 2, 'confirm');
        $current = app(StatementImportApplication::class)->import($owner, $doc->id, 2, $asset->id);
        $new = DB::table('statement_import_rows')->where('statement_import_id', $current->id)->value('id');
        app(StatementRevisionReview::class)->record($owner, $current->id, $prior->id, [$new => $old], [], 'Synthetic correspondence');

        $salary = app(SalaryObligationRegistry::class);
        $employment = (string) Str::uuid();
        $salary->declareEmployment($owner, $employment, (string) Str::uuid());
        $obligation = $salary->record($owner, $employment, '2022-07', 'regular',
            583, null, '2022-07-01', 0, 'Synthetic obligation');
        Sanctum::actingAs($owner, ['*']);
        $payroll = $this->postJson('/api/v1/payslips', ['text' => "Busta paga\nCompetenza: 07/2022\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 9,17\nNetto a pagare: 5,83"])->assertStatus(202)->json('data.id');
        $this->postJson('/api/v1/documents/'.$payroll.'/process')->assertOk();
        $this->postJson('/api/v1/documents/'.$payroll.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        app(ReviewedSalaryPayrollLink::class)->link($owner, $obligation['obligation_id'], $payroll, 1, 0, 'EUR', 'Synthetic payroll association');

        $scope = app(StatementRevisionReview::class)->consumptionScope($owner, $current->id);
        self::assertNotNull($scope);
        $initial = app(HeldRevisionConsumption::class)->inspectVerified($owner, $current->id,
            $scope['current_extraction_id'], $scope['graph_fingerprint']);
        $scope['accounting_state_digest'] = $initial['accounting_state_digest'];
        $docs = [$doc->id, $payroll];
        sort($docs, SORT_STRING);
        return ['asset' => $asset->id, 'document' => $doc->id, 'current' => $current->id,
            'extraction' => $scope['current_extraction_id'], 'scope' => $scope, 'payroll' => $payroll,
            'obligation' => $obligation['obligation_id'], 'docs' => $docs];
    }

    private function assertConsumed(array $fixture, array $result): void
    {
        $report = $result['report'];
        self::assertSame($fixture['scope']['scope_digest'], $report['scope_digest']);
        self::assertSame($fixture['scope']['graph_fingerprint'], $report['graph_fingerprint']);
        self::assertSame($fixture['scope']['accounting_state_digest'], $report['accounting_state_digest']);
        self::assertSame('p2_verified_historical_scope', $report['scope_authentication']);
        self::assertSame('unknown', $report['graph_completeness']);
        self::assertSame([], $report['consumed_sources']);
        self::assertSame([], $report['historical_attestations']);
        self::assertFalse($report['posting_authority']);
        self::assertFalse($report['replacement_authority']);
        self::assertFalse($report['activation_authority']);
        self::assertFalse($report['identity_promoted']);

        // P2 historical review replay can reacquire already-held locks.
        // No document membership can be added after the initial union.
        $locks = $result['locks'];
        self::assertSame('financial_documents', $locks[0]['table']);
        self::assertSame($fixture['docs'], $locks[0]['ids']);
        $tables = array_column($locks, 'table');
        self::assertContains('users', $tables);
        self::assertSame('assets', end($tables));
        self::assertSame(1, count(array_filter($tables, static fn ($table) => $table === 'assets')));
        foreach ($locks as $lock) {
            if ($lock['table'] === 'financial_documents') {
                self::assertSame([], array_values(array_diff($lock['ids'], $fixture['docs'])));
            }
        }
    }

    private function assertNoAccountingWrites(): void
    {
        foreach (['ledger_accounts', 'ledger_postings', 'ledger_posting_sources', 'ledger_period_verifications', 'transactions'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
    }

    private function orderedRace(User $owner, array $first, array $second): array
    {
        $gate = random_int(1000000000, 2000000000);
        $workers = [];
        $held = false;
        try {
            DB::select('SELECT pg_advisory_lock(?)', [$gate]);
            $held = true;
            foreach ([$first, $second] as $index => [$command, $args]) {
                $arguments = [PHP_BINARY, base_path('tests/Support/concurrent_verified_consumption.php'),
                    (string) $owner->id, $command, json_encode($args, JSON_THROW_ON_ERROR)];
                if ($index === 0) {
                    $arguments[] = (string) $gate;
                }
                $worker = new Process($arguments, base_path(), [
                    'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
                    'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) config('database.connections.pgsql.host'),
                    'DB_PORT' => (string) config('database.connections.pgsql.port'),
                    'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
                    'DB_PASSWORD' => (string) config('database.connections.pgsql.password'), 'DB_URL' => false,
                    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'sync',
                ]);
                $worker->setTimeout(30);
                $workers[] = $worker;
                $worker->start();
                self::assertTrue($worker->waitUntil(static fn ($type, $output) => str_contains($output, $index === 0 ? 'LOCKED' : 'READY')));
            }
            $pids = [];
            foreach ($workers as $worker) {
                self::assertSame(1, preg_match('/READY PID=(\d+)/', $worker->getOutput(), $match));
                $pids[] = (int) $match[1];
            }
            $deadline = microtime(true) + 8;
            $blocked = false;
            do {
                $blocked = (bool) DB::selectOne('SELECT CAST(? AS integer) = ANY(pg_blocking_pids(CAST(? AS integer))) AS blocked',
                    [$pids[0], $pids[1]])->blocked;
                if ($blocked || ! $workers[1]->isRunning()) {
                    break;
                }
                usleep(20000);
            } while (microtime(true) < $deadline);
            self::assertTrue($blocked, 'Second process must actually wait for the first transaction.');
            DB::select('SELECT pg_advisory_unlock(?)', [$gate]);
            $held = false;
            $results = [];
            foreach ($workers as $worker) {
                $worker->wait();
                self::assertTrue($worker->isSuccessful(), 'Independent verified-consumption worker failed.');
                self::assertSame(1, preg_match('/RESULT=(\{[^\r\n]+\})/', $worker->getOutput(), $match));
                $results[] = json_decode($match[1], true, 512, JSON_THROW_ON_ERROR);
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
}
