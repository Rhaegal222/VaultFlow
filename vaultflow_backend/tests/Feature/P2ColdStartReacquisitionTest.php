<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\CanonicalStatementMovements;
use App\Services\Reconciliation\CurrentTransferDecision;
use App\Services\Reconciliation\ReviewedStatementBalances;
use App\Services\Reconciliation\StagedTransferReconciliation;
use App\Services\Reconciliation\StatementCompletenessService;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StatementOverlapReview;
use App\Services\Reconciliation\TransferDecisionEvidence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** C73 P2 subset: synthetic historical input, no development dataset or ledger posting. */
final class P2ColdStartReacquisitionTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner, string $label): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => $label, 'type' => 'LIQUIDITY', 'balance' => '0.00']);
    }

    private function fixtures(): array
    {
        $jan = "12/01/2017|12/01/2017|Synthetic debit transfer|8,47|\n20/01/2017|20/01/2017|Synthetic recurring item|1,23|\n20/01/2017|20/01/2017|Synthetic recurring item|1,23|";
        return [
            'jan' => ["01/01/2017 - 31/01/2017", '50,00', '39,07', '0,00', '10,93', $jan],
            'feb' => ["01/02/2017 - 28/02/2017", '39,07', '37,00', '0,00', '2,07', "11/02/2017|11/02/2017|Synthetic purchase|2,07|"],
            'mar' => ["01/03/2017 - 31/03/2017", '37,00', '42,19', '5,19', '0,00', "09/03/2017|09/03/2017|Synthetic receipt||5,19"],
            'b' => ["01/01/2017 - 31/03/2017", '20,00', '28,47', '8,47', '0,00', "13/01/2017|13/01/2017|Synthetic credit transfer||8,47"],
            'overlap' => ["10/01/2017 - 31/01/2017", '50,00', '39,07', '0,00', '10,93', $jan],
        ];
    }

    private function upload(User $owner, array $fixture): \App\Models\FinancialDocument
    {
        [$period, $opening, $closing, $income, $expense, $rows] = $fixture;
        $text = "BancoPosta\nEstratto conto\nPeriodo: $period\nValuta: EUR\nSaldo iniziale: $opening\nSaldo finale: $closing\nTotale entrate: $income\nTotale uscite: $expense\n$rows";
        return app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('historical.txt', $text));
    }

    private function stage(User $owner, Asset $account, array $fixture): array
    {
        $doc = $this->upload($owner, $fixture);
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $service = new StatementImportApplication();
        $receipt = $service->import($owner, $doc->id, 1, $account->id);
        $this->assertFalse($receipt->replayed);
        $this->assertSame($doc->id, $this->upload($owner, $fixture)->id);
        $replay = $service->import($owner, $doc->id, 1, $account->id);
        $this->assertTrue($replay->replayed);
        $this->assertSame($receipt->id, $replay->id);
        $rows = DB::table('statement_import_rows')->where('statement_import_id', $receipt->id)
            ->orderBy('source_page')->orderBy('source_row')->pluck('id')->all();
        return ['document' => $doc->id, 'import' => $receipt->id, 'rows' => $rows, 'status' => $receipt->status];
    }

    private function reconstruct(User $owner, array $order): array
    {
        $a = $this->asset($owner, 'Synthetic account A');
        $b = $this->asset($owner, 'Synthetic account B');
        $fixtures = $this->fixtures();
        $range = new DateRange('2017-01-01', '2017-03-31');
        $scope = [$a->id, $b->id];
        $coverage = new StatementCompletenessService();
        $projection = new CanonicalStatementMovements();
        $this->assertSame([], $projection->forOwner($owner)['movements']);
        $this->assertSame('unobserved', $coverage->evaluate($owner, $range, $scope)['resolved_status']);
        $this->assertSame('unknown', $coverage->evaluate($owner, $range, null)['source_status']);

        $batches = [];
        foreach ($order as $key) {
            $batches[$key] = $this->stage($owner, $key === 'b' ? $b : $a, $fixtures[$key]);
        }
        $partial = $coverage->evaluate($owner, $range, $scope);
        $this->assertSame('partial', $partial['resolved_status']);
        $this->assertEquals([new DateRange('2017-02-01', '2017-02-28')], $partial['accounts'][$a->id]['source']['missing']);
        $this->assertNull($partial['posted_status']);

        $batches['feb'] = $this->stage($owner, $a, $fixtures['feb']);
        $this->assertSame('complete', $coverage->evaluate($owner, $range, $scope)['resolved_status']);
        $batches['overlap'] = $this->stage($owner, $a, $fixtures['overlap']);
        $this->assertSame('requires_review', $batches['overlap']['status']);
        $this->assertSame([$batches['overlap']['import']], $projection->forOwner($owner)['unresolved_import_ids']);
        $blocked = $coverage->evaluate($owner, $range, $scope);
        $this->assertSame('complete', $blocked['source_status']);
        $this->assertSame('partial', $blocked['resolved_status']);

        $out = $batches['jan']['rows'][0];
        $in = $batches['b']['rows'][0];
        $transfers = new StagedTransferReconciliation();
        try {
            $transfers->confirmExact($owner, $out, $in);
            $this->fail('Unresolved overlap allowed confirmation.');
        } catch (ValidationException) {
            $this->assertSame(0, DB::table('staged_transfer_reconciliations')->where('user_id', $owner->id)->count());
        }
        $mapping = array_combine($batches['overlap']['rows'], $batches['jan']['rows']);
        $review = new StatementOverlapReview();
        $receipt = $review->review($owner, $batches['overlap']['import'], $mapping, 'Synthetic reviewed duplicate rows');
        $this->assertFalse($receipt['replayed']);
        $this->assertTrue($review->review($owner, $batches['overlap']['import'], $mapping, 'Synthetic reviewed duplicate rows')['replayed']);
        $current = $projection->forOwner($owner);
        $this->assertSame([], $current['unresolved_import_ids']);
        $this->assertCount(6, $current['movements']);
        $this->assertCount(3, array_unique($batches['jan']['rows']));
        foreach ($mapping as $alias => $root) {
            $this->assertEqualsCanonicalizing([$alias, $root], $current['movements'][$root]['source_ids']);
        }
        $full = $coverage->evaluate($owner, $range, $scope);
        $this->assertSame('complete', $full['source_status']);
        $this->assertSame('complete', $full['resolved_status']);
        $this->assertNull($full['posted_status']);

        $pair = $transfers->confirmExact($owner, $out, $in);
        $this->assertFalse($pair['replayed']);
        $this->assertSame($pair['id'], $transfers->confirmExact($owner, $out, $in)['id']);
        $this->assertSame('reconciled', (new CurrentTransferDecision())->forDecision($owner, $pair['id'])['current_status']);
        $snapshot = (new TransferDecisionEvidence())->forDecision($owner, $pair['id']);
        $this->assertSame('captured', $snapshot['status']);
        $this->assertSame(6, $snapshot['snapshot']['movement_count']);
        $this->assertCount(2, $snapshot['snapshot']['legs'][$out]['source_ids']);
        $this->assertFalse($snapshot['posting_authority']);

        // Independent expected cents and account totals, not derived from parsed fixtures.
        $signature = [];
        foreach ($current['movements'] as $movement) {
            $this->assertSame('EUR', $movement['currency']);
            $this->assertSame(2, $movement['currency_scale']);
            $signature[] = [$movement['asset_id'] === $a->id ? 'A' : 'B', $movement['booking_date'], $movement['amount_minor'], count($movement['source_ids'])];
        }
        sort($signature);
        $this->assertSame([
            ['A', '2017-01-12', -847, 2],
            ['A', '2017-01-20', -123, 2],
            ['A', '2017-01-20', -123, 2],
            ['A', '2017-02-11', -207, 1],
            ['A', '2017-03-09', 519, 1],
            ['B', '2017-01-13', 847, 1],
        ], $signature);
        $balances = new ReviewedStatementBalances();
        $this->assertSame(4219, $balances->currentCandidates($owner, $a->id, '2017-03-31')[0]['amount_minor']);
        $this->assertSame(2847, $balances->currentCandidates($owner, $b->id, '2017-03-31')[0]['amount_minor']);
        $this->assertFalse($balances->currentCandidates($owner, $a->id, '2017-03-31')[0]['qualified']);
        $this->assertSame('0.00', $a->refresh()->balance);
        $this->assertSame('0.00', $b->refresh()->balance);
        $this->assertSame(5, DB::table('statement_imports')->where('user_id', $owner->id)->count());
        $this->assertSame(5, DB::table('financial_documents')->where('user_id', $owner->id)->count());
        $this->assertSame(9, DB::table('statement_import_rows as r')->join('statement_imports as i', 'i.id', '=', 'r.statement_import_id')->where('i.user_id', $owner->id)->count());

        // Reprocessing an old source must withdraw its current evidence without
        // erasing historical decisions or manufacturing new identities.
        DB::table('financial_documents')->where('id', $batches['b']['document'])->update(['status' => 'pending']);
        app(DocumentProcessingService::class)->process($owner, $batches['b']['document']);
        $this->assertSame('partial', $coverage->evaluate($owner, $range, $scope)['resolved_status']);
        $this->assertSame('requires_review', (new CurrentTransferDecision())->forDecision($owner, $pair['id'])['current_status']);
        $this->assertSame($snapshot, (new TransferDecisionEvidence())->forDecision($owner, $pair['id']));
        $this->assertDatabaseCount('transactions', 0);
        return ['signature' => $signature, 'document_ids' => array_column($batches, 'document'), 'pair' => $pair['id']];
    }

    public function test_historical_reacquisition_from_empty_tables_with_different_upload_orders(): void
    {
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        foreach (['financial_documents', 'document_extractions', 'document_reviews', 'statement_imports',
            'statement_import_rows', 'statement_balance_observations', 'staged_transfer_reconciliations',
            'statement_overlap_reviews', 'statement_processing_runs', 'transactions', 'assets', 'jobs'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }
        $first = $this->reconstruct(User::factory()->create(), ['jan', 'mar', 'b']);
        $secondOwner = User::factory()->create();
        $second = $this->reconstruct($secondOwner, ['b', 'mar', 'jan']);
        $this->assertSame($first['signature'], $second['signature']);
        $this->assertSame([], array_intersect($first['document_ids'], $second['document_ids']));
        $this->assertNotSame($first['pair'], $second['pair']);
        $this->assertDatabaseCount('financial_documents', 10);
        $this->assertDatabaseCount('statement_imports', 10);
        $this->assertDatabaseCount('statement_import_rows', 18);
        $this->assertDatabaseCount('statement_overlap_reviews', 2);
        $this->assertDatabaseCount('staged_transfer_reconciliations', 2);
        $this->assertDatabaseCount('transactions', 0);
    }
}
