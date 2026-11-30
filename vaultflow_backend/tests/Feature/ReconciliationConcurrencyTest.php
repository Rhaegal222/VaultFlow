<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\ReviewedSalaryPayrollLink;
use App\Services\Reconciliation\SalaryObligationRegistry;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StatementProcessingRuns;
use App\Services\Reconciliation\ObservationRegistry;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\Process\Process;
use Tests\TestCase;

final class ReconciliationConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    private function payroll(User $owner): array
    {
        $registry = new SalaryObligationRegistry();
        $employment = (string) Str::uuid();
        $registry->declareEmployment($owner, $employment, (string) Str::uuid());
        $obligation = $registry->record($owner, $employment, '2022-01', 'regular', 8700, null, '2022-01-01', 0, 'Synthetic declaration');
        Sanctum::actingAs($owner, ['*']);
        $text = "Busta paga\nCompetenza: 01/2022\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 113,00\nNetto a pagare: 85,00";
        $doc = $this->postJson('/api/v1/payslips', ['text' => $text])->assertStatus(202)->json('data.id');
        $this->postJson('/api/v1/documents/'.$doc.'/process')->assertOk();
        $this->postJson('/api/v1/documents/'.$doc.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        $link = (new ReviewedSalaryPayrollLink())->link($owner, $obligation['obligation_id'], $doc, 1, 0, 'EUR', 'Synthetic reviewed link');
        return [$obligation['obligation_id'], $obligation['revision_id'], $link['id']];
    }

    private function stage(User $owner, string $amount, bool $credit, string $label): string
    {
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic bank', 'type' => 'LIQUIDITY']);
        $closing = $credit ? $amount : '0,00';
        $opening = $credit ? '0,00' : $amount;
        $income = $credit ? $amount : '0,00';
        $expense = $credit ? '0,00' : $amount;
        $row = $credit ? '|'.$amount : $amount.'|';
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/06/2022 - 30/06/2022\nValuta: EUR\nSaldo iniziale: $opening\nSaldo finale: $closing\nTotale entrate: $income\nTotale uscite: $expense\n10/06/2022|10/06/2022|$label|$row";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('salary.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $batch = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
        return DB::table('statement_import_rows')->where('statement_import_id', $batch->id)->value('id');
    }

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
                $worker = new Process([PHP_BINARY, base_path('tests/Support/concurrent_reconciliation.php'),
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
                $this->assertTrue($worker->isSuccessful(), 'Independent reconciliation worker failed.');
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

    /** Hold the first command's uncommitted locks, prove the second waits on it,
     * then commit. No sleep-based assumption about which command won. */
    private function orderedRace(User $owner, array $first, array $second): array
    {
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        $start = random_int(100000, 999999999);
        $gate = random_int(1000000000, 2000000000);
        $workers = [];
        $held = false;
        try {
            DB::select('SELECT pg_advisory_lock(?)', [$gate]);
            $held = true;
            foreach ([$first, $second] as $index => [$command, $args]) {
                $arguments = [PHP_BINARY, base_path('tests/Support/concurrent_reconciliation.php'),
                    (string) $owner->id, (string) $start, $command, json_encode($args, JSON_THROW_ON_ERROR)];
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
                $this->assertTrue($worker->waitUntil(static fn ($type, $output) => str_contains($output, $index === 0 ? 'LOCKED' : 'READY')));
            }
            $pids = [];
            foreach ($workers as $worker) {
                $this->assertSame(1, preg_match('/READY PID=(\d+)/', $worker->getOutput(), $match));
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
            $this->assertTrue($blocked, 'Second process must actually wait for the first transaction.');
            DB::select('SELECT pg_advisory_unlock(?)', [$gate]);
            $held = false;
            $results = [];
            foreach ($workers as $worker) {
                $worker->wait();
                $this->assertTrue($worker->isSuccessful(), 'Ordered reconciliation worker failed.');
                $this->assertSame(1, preg_match('/RESULT=(\{[^\r\n]+\})/', $worker->getOutput(), $match));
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


    public function test_ordered_lazy_fx_receipt_duplicate_and_conflicting_provider(): void
    {
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        $owner = User::factory()->create();
        try {
            $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic concurrent FX', 'type' => 'LIQUIDITY']);
            $reference = '2020-06-01';
            $cutoff = '2020-06-02T12:00:00Z';
            $revision = (string) Str::uuid();
            $capture = (string) Str::uuid();
            $command = (string) Str::uuid();
            // Missing selection deliberately has no candidate; provider/version
            // still belong to the immutable command scope.
            $args = [$command, $asset->id, $reference, $cutoff, $revision, $capture,
                'synthetic-fx', 'v1', ['status' => 'missing']];
            $duplicate = $args;
            $duplicate[8] = ['status' => 'invalidated'];
            $results = $this->orderedRace($owner, ['public_fx_receipt', $args], ['public_fx_receipt', $duplicate]);
            $this->assertSame(['ok', 'ok'], array_column($results, 'outcome'));
            $this->assertSame([false, true], array_column($results, 'replayed'));
            $this->assertSame([1, 0], array_column($results, 'selection_calls'));
            $this->assertSame($results[0]['id'], $results[1]['id']);
            $original = $results[0]['receipt'];
            $this->assertSame(array_replace($original, ['replayed' => true]), $results[1]['receipt']);
            $this->assertSame('public_reference_missing', $original['result']['blocker']);
            $this->assertNull($original['current_validity']);
            $this->assertFalse($original['binding_authority']);
            $this->assertDatabaseCount('public_fx_comparison_receipts', 1);

            $args[0] = (string) Str::uuid();
            $conflict = $args;
            $conflict[7] = 'v2';
            $results = $this->orderedRace($owner, ['public_fx_receipt', $args], ['public_fx_receipt', $conflict]);
            $this->assertSame(['ok', 'rejected'], array_column($results, 'outcome'));
            $this->assertSame([1, 0], array_column($results, 'selection_calls'));
            $this->assertDatabaseCount('public_fx_comparison_receipts', 2);
            $this->assertDatabaseCount('valuation_evidence_receipts', 0);
            $this->assertDatabaseCount('transactions', 0);
        } finally {
            // Only synthetic committed fixtures; keep production guards intact.
            User::query()->whereKey($owner->id)->delete();
        }
    }

    public function test_ordered_revision_reprocess_and_review_both_lock_schedules(): void
    {
        foreach ([true, false] as $reviewFirst) {
            $owner = User::factory()->create();
            try {
                $old = $this->stage($owner, '61,00', false, 'Synthetic ordered review');
                [$prior, $document, $asset] = $this->revisionScope($old);
                [$current, $new] = $this->nextRevision($owner, $document, $asset, 2);
                $reviewCommand = ['revision_review', [$current, $prior, [$new => $old], [], 'Synthetic correspondence']];
                $reprocessCommand = ['revision_reprocess', [$document, $asset, 2]];
                $results = $reviewFirst
                    ? $this->orderedRace($owner, $reviewCommand, $reprocessCommand)
                    : $this->orderedRace($owner, $reprocessCommand, $reviewCommand);
                $this->assertSame(['ok', $reviewFirst ? 'ok' : 'rejected'], array_column($results, 'outcome'));
                $service = new \App\Services\Reconciliation\StatementRevisionReview();
                $this->assertSame($reviewFirst ? 'revision_review_recorded' : 'not_recorded', $service->status($owner, $current)['status']);
                $this->assertContains('stale_or_unconfirmed_revision', $service->activationPrerequisites($owner, $current)['blockers']);
                $latest = $results[$reviewFirst ? 1 : 0]['id'];
                $this->assertFalse($service->activationPrerequisites($owner, $latest)['activation_allowed']);
                $this->assertDatabaseCount('statement_revision_reviews', $reviewFirst ? 1 : 0);
                $this->assertDatabaseCount('transactions', 0);
            } finally {
                User::query()->whereKey($owner->id)->delete();
            }
        }
    }

    public function test_ordered_transfer_and_reprocess_both_lock_schedules(): void
    {
        foreach ([true, false] as $transferFirst) {
            $owner = User::factory()->create();
            try {
                $out = $this->stage($owner, '63,00', false, 'Synthetic ordered debit');
                $in = $this->stage($owner, '63,00', true, 'Synthetic ordered credit');
                [$prior, $document, $asset] = $this->revisionScope($out);
                $transfer = ['transfer', [$out, $in]];
                $reprocess = ['revision_reprocess', [$document, $asset, 1]];
                $results = $transferFirst
                    ? $this->orderedRace($owner, $transfer, $reprocess)
                    : $this->orderedRace($owner, $reprocess, $transfer);
                $this->assertSame(['ok', $transferFirst ? 'ok' : 'rejected'], array_column($results, 'outcome'));
                $current = $results[$transferFirst ? 1 : 0]['id'];
                $new = DB::table('statement_import_rows')->where('statement_import_id', $current)->value('id');
                $review = new \App\Services\Reconciliation\StatementRevisionReview();
                $review->record($owner, $current, $prior, [$new => $out], [], 'Synthetic held correspondence');
                $report = $review->activationPrerequisites($owner, $current);
                $this->assertSame('inspected', $report['historical_dependencies']['status']);
                $this->assertSame($transferFirst ? 1 : 0, $report['historical_dependencies']['authenticated_transfer_snapshots']);
                $this->assertDatabaseCount('staged_transfer_active_legs', $transferFirst ? 2 : 0);
                $this->assertDatabaseMissing('staged_transfer_active_legs', ['statement_import_row_id' => $new]);
                $this->assertFalse($report['activation_allowed']);
                $this->assertDatabaseCount('transactions', 0);
            } finally {
                User::query()->whereKey($owner->id)->delete();
            }
        }
    }

    private function outcomes(array $results): array
    {
        $outcomes = array_column($results, 'outcome');
        sort($outcomes);
        return $outcomes;
    }

    private function revisionScope(string $rowId): array
    {
        $row = DB::table('statement_import_rows as r')->join('statement_imports as i', 'i.id', '=', 'r.statement_import_id')
            ->where('r.id', $rowId)->first(['i.id', 'i.financial_document_id', 'i.asset_id']);
        return [$row->id, $row->financial_document_id, $row->asset_id];
    }

    private function nextRevision(User $owner, string $document, string $asset, int $revision): array
    {
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        app(DocumentProcessingService::class)->process($owner, $document);
        app(DocumentReviewService::class)->decide($owner, $document, $revision, 'confirm');
        $receipt = app(StatementImportApplication::class)->import($owner, $document, $revision, $asset);
        return [$receipt->id, DB::table('statement_import_rows')->where('statement_import_id', $receipt->id)->value('id')];
    }

    public function test_concurrent_revision_review_replays_once_and_rejects_competing_mapping(): void
    {
        $owner = User::factory()->create();
        try {
            $old = $this->stage($owner, '41,00', false, 'Synthetic revision replay debit');
            [$prior, $document, $asset] = $this->revisionScope($old);
            [$current, $new] = $this->nextRevision($owner, $document, $asset, 2);
            $args = [$current, $prior, [$new => $old], [], 'Synthetic correspondence'];
            $results = $this->race($owner, [['revision_review', $args], ['revision_review', $args]]);
            $this->assertSame(['ok', 'ok'], $this->outcomes($results));
            $this->assertSame($results[0]['id'], $results[1]['id']);
            $this->assertNotSame($results[0]['replayed'], $results[1]['replayed']);
            [$latest, $latestRow] = $this->nextRevision($owner, $document, $asset, 3);
            $results = $this->race($owner, [
                ['revision_review', [$latest, $current, [$latestRow => $new], [], 'Synthetic retained']],
                ['revision_review', [$latest, $current, [$latestRow => null], [$new], 'Synthetic unmatched']],
            ]);
            $this->assertSame(['ok', 'rejected'], $this->outcomes($results));
            $this->assertDatabaseCount('statement_revision_reviews', 2);
            $this->assertDatabaseCount('statement_import_rows', 3);
            $report = (new \App\Services\Reconciliation\StatementRevisionReview())->activationPrerequisites($owner, $latest);
            $this->assertFalse($report['activation_allowed']);
            $this->assertSame(2, $report['historical_dependencies']['authenticated_revision_receipts']);
            $this->assertDatabaseCount('transactions', 0);
        } finally {
            $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
            User::query()->whereKey($owner->id)->delete();
        }
    }

    public function test_revision_review_and_reprocess_preserve_only_historical_correspondence(): void
    {
        $owner = User::factory()->create();
        try {
            $old = $this->stage($owner, '43,00', false, 'Synthetic revision race debit');
            [$prior, $document, $asset] = $this->revisionScope($old);
            [$current, $new] = $this->nextRevision($owner, $document, $asset, 2);
            $results = $this->race($owner, [
                ['revision_review', [$current, $prior, [$new => $old], [], 'Synthetic revision review']],
                ['revision_reprocess', [$document, $asset, 2]],
            ]);
            $this->assertSame('ok', $results[1]['outcome']);
            $this->assertContains($results[0]['outcome'], ['ok', 'rejected']);
            $review = new \App\Services\Reconciliation\StatementRevisionReview();
            $history = $review->status($owner, $current);
            $this->assertSame($results[0]['outcome'] === 'ok' ? 'revision_review_recorded' : 'not_recorded', $history['status']);
            $this->assertDatabaseCount('statement_revision_reviews', $results[0]['outcome'] === 'ok' ? 1 : 0);
            $this->assertContains('stale_or_unconfirmed_revision', $review->activationPrerequisites($owner, $current)['blockers']);
            $this->assertContains('correspondence_not_recorded', $review->activationPrerequisites($owner, $results[1]['id'])['blockers']);
            $this->assertDatabaseCount('statement_imports', 3);
            $this->assertDatabaseCount('statement_import_rows', 3);
            $this->assertSame([], (new \App\Services\Reconciliation\CanonicalStatementMovements())->forOwner($owner)['movements']);
            $this->assertDatabaseCount('transactions', 0);
        } finally {
            $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
            User::query()->whereKey($owner->id)->delete();
        }
    }

    public function test_transfer_confirmation_racing_reprocess_never_reserves_new_revision(): void
    {
        $owner = User::factory()->create();
        try {
            $out = $this->stage($owner, '47,00', false, 'Synthetic revision transfer debit');
            $in = $this->stage($owner, '47,00', true, 'Synthetic revision transfer credit');
            [$prior, $document, $asset] = $this->revisionScope($out);
            $results = $this->race($owner, [
                ['transfer', [$out, $in]],
                ['revision_reprocess', [$document, $asset, 1]],
            ]);
            $this->assertSame('ok', $results[1]['outcome']);
            $this->assertContains($results[0]['outcome'], ['ok', 'rejected']);
            $current = $results[1]['id'];
            $new = DB::table('statement_import_rows')->where('statement_import_id', $current)->value('id');
            $review = new \App\Services\Reconciliation\StatementRevisionReview();
            $review->record($owner, $current, $prior, [$new => $out], [], 'Synthetic held correspondence');
            $report = $review->activationPrerequisites($owner, $current);
            $confirmed = $results[0]['outcome'] === 'ok' ? 1 : 0;
            $this->assertSame('inspected', $report['historical_dependencies']['status']);
            $this->assertSame($confirmed, $report['historical_dependencies']['authenticated_transfer_snapshots']);
            $this->assertDatabaseCount('staged_transfer_reconciliations', $confirmed);
            $this->assertDatabaseCount('staged_transfer_active_legs', $confirmed * 2);
            $this->assertDatabaseMissing('staged_transfer_active_legs', ['statement_import_row_id' => $new]);
            $this->assertFalse($report['activation_allowed']);
            $this->assertDatabaseCount('transactions', 0);
        } finally {
            $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
            User::query()->whereKey($owner->id)->delete();
        }
    }

    public function test_transfer_confirmation_and_reversal_are_serialized_across_processes(): void
    {
        $owner = User::factory()->create();
        try {
            $out = $this->stage($owner, '17,00', false, 'Synthetic debit');
            $in = $this->stage($owner, '17,00', true, 'Synthetic credit');
            $results = $this->race($owner, [['transfer', [$out, $in]], ['transfer', [$out, $in]]]);
            $this->assertSame(['ok', 'ok'], $this->outcomes($results));
            $this->assertSame($results[0]['id'], $results[1]['id']);
            $this->assertNotSame($results[0]['replayed'], $results[1]['replayed']);
            $this->assertDatabaseCount('staged_transfer_reconciliations', 1);
            $this->assertDatabaseCount('staged_transfer_active_legs', 2);
            $args = [$results[0]['id'], 'Synthetic correction'];
            $reverse = $this->race($owner, [['reverse', $args], ['reverse', $args]]);
            $this->assertSame(['ok', 'ok'], $this->outcomes($reverse));
            $this->assertSame($reverse[0]['id'], $reverse[1]['id']);
            $this->assertNotSame($reverse[0]['replayed'], $reverse[1]['replayed']);
            $this->assertDatabaseCount('staged_transfer_active_legs', 0);
            $this->assertDatabaseCount('staged_transfer_reversals', 1);
            $this->assertDatabaseCount('transactions', 0);
        } finally {
            // Remove only committed synthetic decisions before guarded rollback.
            $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
            if (DB::table('staged_transfer_reconciliations')->where('user_id', $owner->id)->exists()) {
                $owner->delete();
            }
        }
    }

    public function test_transfer_and_salary_compete_for_one_credit(): void
    {
        $owner = User::factory()->create();
        try {
            [$obligation, $revision, $payroll] = $this->payroll($owner);
            $out = $this->stage($owner, '19,00', false, 'Synthetic debit');
            $in = $this->stage($owner, '19,00', true, 'Synthetic credit');
            $results = $this->race($owner, [
                ['transfer', [$out, $in]],
                ['salary', [$obligation, $revision, $payroll, (string) Str::uuid(), [$in], 'Synthetic reviewed credit']],
            ]);
            $this->assertSame(['ok', 'rejected'], $this->outcomes($results));
            $transfer = DB::table('staged_transfer_active_legs')->where('statement_import_row_id', $in)->count();
            $salary = DB::table('salary_receipt_active')->where('movement_id', $in)->count();
            $this->assertSame(1, $transfer + $salary);
            $this->assertDatabaseCount('transactions', 0);
        } finally {
            // Remove only committed synthetic decisions before guarded rollback.
            $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
            if (DB::table('staged_transfer_reconciliations')->where('user_id', $owner->id)->exists()) {
                $owner->delete();
            }
        }
    }

    public function test_concurrent_salary_allocations_cannot_exceed_payroll(): void
    {
        $owner = User::factory()->create();
        [$obligation, $revision, $payroll] = $this->payroll($owner);
        $a = $this->stage($owner, '53,00', true, 'Synthetic credit A');
        $b = $this->stage($owner, '57,00', true, 'Synthetic credit B');
        $results = $this->race($owner, [
            ['salary', [$obligation, $revision, $payroll, (string) Str::uuid(), [$a], 'Synthetic reviewed A']],
            ['salary', [$obligation, $revision, $payroll, (string) Str::uuid(), [$b], 'Synthetic reviewed B']],
        ]);
        $this->assertSame(['ok', 'rejected'], $this->outcomes($results));
        $this->assertDatabaseCount('salary_receipt_decisions', 1);
        $this->assertDatabaseCount('salary_receipt_allocations', 1);
        $this->assertDatabaseCount('salary_receipt_active', 1);
        $this->assertContains((int) DB::table('salary_receipt_allocations')->sum('amount_minor'), [5300, 5700]);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_conflicting_observation_versions_are_not_lost_updates(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic race asset', 'type' => 'LIQUIDITY']);
        $source = (string) Str::uuid();
        (new ObservationRegistry())->record($owner, $asset->id, $source, 'quantity', 'manual', null, '2042-01-01', '1', 0, 'Synthetic initial');
        $args = [$asset->id, $source, 'quantity', 'manual', null, '2042-01-01'];
        $results = $this->race($owner, [
            ['observation', [...$args, '2', 1, 'Synthetic correction A']],
            ['observation', [...$args, '3', 1, 'Synthetic correction B']],
        ]);
        $this->assertSame(['ok', 'rejected'], $this->outcomes($results));
        $this->assertDatabaseCount('observation_streams', 1);
        $this->assertDatabaseCount('observation_revisions', 2);
        $this->assertContains(DB::table('observation_revisions')->where('version', 2)->value('exact_value'), ['2', '3']);
        $this->assertDatabaseHas('observation_revisions', ['version' => 1, 'exact_value' => '1']);
    }

    public function test_concurrent_run_claim_produces_one_durable_receipt(): void
    {
        Queue::fake();
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic job account', 'type' => 'LIQUIDITY']);
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/06/2022 - 30/06/2022\nValuta: EUR\nSaldo iniziale: 12,00\nSaldo finale: 9,00\nTotale entrate: 0,00\nTotale uscite: 3,00\n10/06/2022|10/06/2022|Synthetic job debit|3,00|";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('job.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $runs = new StatementProcessingRuns();
        $id = $runs->submit($owner, $doc->id, 1, $asset->id, (string) Str::uuid());
        $results = $this->race($owner, [['run', [$id]], ['run', [$id]]]);
        $this->assertSame(['ok', 'ok'], $this->outcomes($results));
        $this->assertSame('succeeded', $runs->status($owner, $id)['status']);
        $this->assertSame(1, $runs->status($owner, $id)['attempts']);
        $this->assertDatabaseCount('statement_processing_runs', 1);
        $this->assertDatabaseCount('statement_imports', 1);
        $this->assertDatabaseCount('statement_import_rows', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_database_queue_transports_encrypted_recovered_and_duplicate_jobs(): void
    {
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        config([
            'queue.default' => 'database',
            'queue.connections.database.connection' => 'pgsql',
            'queue.connections.database.queue' => 'p2-reconciliation-test',
            'queue.connections.database.retry_after' => 90,
        ]);
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic queue account', 'type' => 'LIQUIDITY', 'balance' => '11.00']);
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/08/2021 - 31/08/2021\nValuta: EUR\nSaldo iniziale: 8,00\nSaldo finale: 6,00\nTotale entrate: 0,00\nTotale uscite: 2,00\n10/08/2021|10/08/2021|Synthetic queue debit|2,00|";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('queue.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $runs = new StatementProcessingRuns();
        $operation = (string) Str::uuid();
        $id = $runs->submit($owner, $doc->id, 1, $asset->id, $operation);
        $queue = DB::table('jobs')->where('queue', 'p2-reconciliation-test');
        $this->assertSame(1, (clone $queue)->count());
        $payload = (clone $queue)->value('payload');
        $this->assertStringNotContainsString($id, $payload);
        $this->assertStringNotContainsString($doc->id, $payload);
        $this->assertStringNotContainsString('Synthetic queue debit', $payload);
        // Simulate a lost dispatch, without changing the durable run.
        (clone $queue)->delete();
        DB::table('statement_processing_runs')->where('id', $id)->update(['created_at' => now()->subMinutes(4)]);
        $result = (new \App\Services\Reconciliation\RecoverStatementProcessingRuns())->recover();
        $this->assertSame(1, $result['redispatched']);
        $this->assertSame($id, $runs->submit($owner, $doc->id, 1, $asset->id, $operation));
        $this->assertSame(2, (clone $queue)->count());

        $workers = [];
        try {
            for ($i = 0; $i < 2; $i++) {
                $worker = new Process([PHP_BINARY, base_path('tests/Support/statement_queue_worker.php')], base_path(), [
                    'APP_ENV' => 'testing', 'APP_KEY' => config('app.key'), 'DB_CONNECTION' => 'pgsql',
                    'DB_DATABASE' => 'vaultflow_test', 'DB_HOST' => (string) config('database.connections.pgsql.host'),
                    'DB_PORT' => (string) config('database.connections.pgsql.port'),
                    'DB_USERNAME' => (string) config('database.connections.pgsql.username'),
                    'DB_PASSWORD' => (string) config('database.connections.pgsql.password'), 'DB_URL' => false,
                    'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'QUEUE_CONNECTION' => 'database',
                    'DB_QUEUE_CONNECTION' => 'pgsql', 'DB_QUEUE' => 'p2-reconciliation-test', 'DB_QUEUE_TABLE' => 'jobs',
                    'DB_QUEUE_RETRY_AFTER' => '90',
                ]);
                $worker->setTimeout(75);
                $workers[] = $worker;
                $worker->run();
                $this->assertTrue($worker->isSuccessful(), 'Independent database queue worker failed.');
            }
        } finally {
            foreach ($workers as $worker) {
                $worker->stop(1);
            }
        }

        $this->assertSame(0, (clone $queue)->count());
        $this->assertDatabaseCount('failed_jobs', 0);
        $state = $runs->status($owner, $id);
        $this->assertSame('succeeded', $state['status']);
        $this->assertSame(1, $state['attempts']);
        $this->assertSame('evaluated', $state['historical_result']['status']);
        $this->assertFalse($state['historical_result']['posting_authority']);
        $this->assertDatabaseCount('statement_processing_runs', 1);
        $this->assertDatabaseCount('statement_imports', 1);
        $this->assertDatabaseCount('statement_import_rows', 1);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('11.00', $asset->refresh()->balance);
    }


    public function test_reviewed_confirmation_and_rejection_are_mutually_exclusive_across_processes(): void
    {
        $owner = User::factory()->create();
        $out = $this->stage($owner, '23,00', false, 'Synthetic debit');
        $in = $this->stage($owner, '23,00', true, 'Synthetic credit');
        try {
            $results = $this->race($owner, [
                ['reviewed_transfer', [$out, $in, 'Synthetic confirmation']],
                ['reject_transfer', [$out, $in, 'Synthetic rejection']],
            ]);
            $this->assertSame(['ok', 'rejected'], $this->outcomes($results));
            $confirmed = DB::table('staged_transfer_reconciliations')->count();
            $rejected = DB::table('staged_transfer_rejections')->count();
            $this->assertSame(1, $confirmed + $rejected);
            $this->assertDatabaseCount('p2_active_movement_reservations', $confirmed * 2);
            $this->assertDatabaseCount('transactions', 0);
        } finally {
            // Committed fixtures must be removed before DatabaseMigrations rolls back.
            // Never relax the production migration's historical-data guard.
            $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
            $owner->delete();
        }
    }


    public function test_keyed_legacy_import_is_serialized_across_independent_processes(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic replay account', 'type' => 'LIQUIDITY']);
        $key = (string) Str::uuid();
        $row = ['date' => '2048-04-03', 'value_date' => null, 'amount' => 37.0, 'currency' => 'EUR',
            'type' => 'INCOME', 'description' => 'Synthetic replay', 'category_id' => null,
            'from_asset_id' => null, 'to_asset_id' => $asset->id];
        try {
            // Legitimately repeated identical rows in one command must survive.
            $args = [$key, [$row, $row]];
            $results = $this->race($owner, [['legacy_import', $args], ['legacy_import', $args]]);
            $this->assertSame(['ok', 'ok'], $this->outcomes($results));
            $this->assertSame($results[0]['ids'], $results[1]['ids']);
            $this->assertCount(2, array_unique($results[0]['ids']));
            $this->assertNotSame($results[0]['replayed'], $results[1]['replayed']);
            $this->assertDatabaseCount('transactions', 2);
            $this->assertDatabaseCount('legacy_transaction_import_receipts', 1);

            $otherKey = (string) Str::uuid();
            $conflict = $this->race($owner, [
                ['legacy_import', [$otherKey, [$row]]],
                ['legacy_import', [$otherKey, [array_replace($row, ['description' => 'Synthetic competing command'])]]],
            ]);
            $this->assertSame(['ok', 'rejected'], $this->outcomes($conflict));
            $this->assertDatabaseCount('transactions', 3);
            $this->assertDatabaseCount('legacy_transaction_import_receipts', 2);
        } finally {
            // Delete only committed test receipts so guarded rollback remains intact.
            $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
            DB::table('legacy_transaction_import_receipts')->where('user_id', $owner->id)->delete();
        }
    }
}
