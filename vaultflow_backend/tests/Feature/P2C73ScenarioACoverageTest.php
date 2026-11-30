<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\CanonicalStatementMovements;
use App\Services\Reconciliation\ReviewedStatementBalances;
use App\Services\Reconciliation\StagedTransferReconciliation;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** C73 scenario A: exact P6 synthetic May inputs, P2 staged evidence only. */
final class P2C73ScenarioACoverageTest extends TestCase
{
    use RefreshDatabase;

    private function stage(User $owner, Asset $account, string $text): array
    {
        $upload = fn () => app(DocumentIngestionService::class)->ingest($owner,
            UploadedFile::fake()->createWithContent('scenario-a.txt', $text));
        $document = $upload();
        app(DocumentProcessingService::class)->process($owner, $document->id);
        app(DocumentReviewService::class)->decide($owner, $document->id, 1, 'confirm');
        $service = new StatementImportApplication();
        $receipt = $service->import($owner, $document->id, 1, $account->id);
        self::assertSame('staged', $receipt->status);
        self::assertFalse($receipt->replayed);
        self::assertSame($document->id, $upload()->id);
        $replay = $service->import($owner, $document->id, 1, $account->id);
        self::assertTrue($replay->replayed);
        self::assertSame($receipt->id, $replay->id);
        return DB::table('statement_import_rows')->where('statement_import_id', $receipt->id)
            ->orderBy('source_row')->pluck('id')->all();
    }

    public function test_scenario_a_bank_evidence_has_exact_coverage_and_no_posted_authority(): void
    {
        self::assertSame('pgsql', config('database.default'));
        foreach (['financial_documents', 'statement_imports', 'statement_import_rows',
            'statement_balance_observations', 'transactions', 'salary_receipt_allocations'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }

        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $a = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic account A', 'type' => 'LIQUIDITY', 'balance' => '0.00']);
        $b = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic account B', 'type' => 'LIQUIDITY', 'balance' => '0.00']);
        $path = '/api/v1/documents/reconciliation/coverage';
        $scope = ['start' => '2016-04-01', 'end' => '2016-05-31', 'account_ids' => [$a->id, $b->id]];
        $this->postJson($path, array_replace($scope, ['account_ids' => null]))->assertOk()
            ->assertJsonPath('data.scope_known', false)->assertJsonPath('data.source_status', 'unknown')
            ->assertJsonPath('data.resolved_status', 'unknown')->assertJsonPath('data.posted_status', null);
        $this->postJson($path, $scope)->assertOk()->assertJsonPath('data.source_status', 'unobserved')
            ->assertJsonPath('data.resolved_status', 'unobserved')->assertJsonPath('data.posted_status', null);

        // Independent expected cents are fixed by P6 scenario A. Dates below are
        // synthetic choices within May, with transfer bookings one day apart.
        $textB = "BancoPosta\nEstratto conto\nPeriodo: 01/05/2016 - 31/05/2016\nValuta: EUR\nSaldo iniziale: 3,00\nSaldo finale: 1,93\nTotale entrate: 1,14\nTotale uscite: 2,21\n"
            ."12/05/2016|12/05/2016|Synthetic transfer credit||0,83\n"
            ."18/05/2016|18/05/2016|Synthetic purchase|2,21|\n"
            ."23/05/2016|23/05/2016|Synthetic refund||0,31";
        [$credit] = $this->stage($owner, $b, $textB);
        $this->postJson($path, $scope)->assertOk()->assertJsonPath('data.resolved_status', 'partial')
            ->assertJsonPath('data.accounts.'.$a->id.'.source.status', 'unobserved')
            ->assertJsonPath('data.accounts.'.$b->id.'.source.status', 'partial');

        $textA = "BancoPosta\nEstratto conto\nPeriodo: 01/05/2016 - 31/05/2016\nValuta: EUR\nSaldo iniziale: 4,00\nSaldo finale: 11,50\nTotale entrate: 8,75\nTotale uscite: 1,25\n"
            ."04/05/2016|04/05/2016|Synthetic salary receipt||8,75\n"
            ."08/05/2016|08/05/2016|Synthetic purchase|0,42|\n"
            ."11/05/2016|11/05/2016|Synthetic transfer debit|0,83|";
        [, , $debit] = $this->stage($owner, $a, $textA);

        $coverage = $this->postJson($path, $scope)->assertOk()
            ->assertJsonPath('data.scope_known', true)->assertJsonPath('data.source_status', 'partial')
            ->assertJsonPath('data.resolved_status', 'partial')->assertJsonPath('data.posted_status', null);
        foreach ([$a, $b] as $account) {
            $base = 'data.accounts.'.$account->id;
            $coverage->assertJsonPath($base.'.source.covered', [['start' => '2016-05-01', 'end' => '2016-05-31']])
                ->assertJsonPath($base.'.source.missing', [['start' => '2016-04-01', 'end' => '2016-04-30']])
                ->assertJsonCount(1, $base.'.source_revision_ids')->assertJsonPath($base.'.posted', null);
        }
        $this->postJson($path, array_replace($scope, ['end' => '2016-04-30']))->assertOk()
            ->assertJsonPath('data.resolved_status', 'unobserved')->assertJsonPath('data.posted_status', null);
        $may = array_replace($scope, ['start' => '2016-05-01']);
        $full = $this->postJson($path, $may)->assertOk()->assertJsonPath('data.resolved_status', 'complete')
            ->assertJsonPath('data.posted_status', null)->json('data');
        self::assertSame($full, $this->postJson($path, array_replace($may, ['account_ids' => [$b->id, $a->id]]))
            ->assertOk()->json('data'));

        $projection = (new CanonicalStatementMovements())->forOwner($owner);
        self::assertSame([], $projection['unresolved_import_ids']);
        $signature = [];
        foreach ($projection['movements'] as $movement) {
            self::assertSame('EUR', $movement['currency']);
            self::assertSame(2, $movement['currency_scale']);
            self::assertCount(1, $movement['source_ids']);
            $signature[] = [$movement['asset_id'] === $a->id ? 'A' : 'B', $movement['booking_date'], $movement['amount_minor']];
        }
        sort($signature);
        self::assertSame([
            ['A', '2016-05-04', 875], ['A', '2016-05-08', -42], ['A', '2016-05-11', -83],
            ['B', '2016-05-12', 83], ['B', '2016-05-18', -221], ['B', '2016-05-23', 31],
        ], $signature);
        $transfer = new StagedTransferReconciliation();
        $pair = $transfer->confirmExact($owner, $debit, $credit);
        self::assertFalse($pair['replayed']);
        self::assertSame($pair['id'], $transfer->confirmExact($owner, $debit, $credit)['id']);

        foreach ([[$a, 1150], [$b, 193]] as [$account, $expected]) {
            $balances = new ReviewedStatementBalances();
            self::assertSame([], $balances->currentCandidates($owner, $account->id, '2016-04-30'));
            $mayBalances = $balances->currentCandidates($owner, $account->id, '2016-05-31');
            self::assertCount(1, $mayBalances);
            self::assertSame($expected, $mayBalances[0]['amount_minor']);
            self::assertFalse($mayBalances[0]['qualified']);
            self::assertSame('0.00', $account->refresh()->balance);
        }

        $foreign = User::factory()->create();
        Sanctum::actingAs($foreign, ['*']);
        $this->postJson($path, $scope)->assertUnprocessable();
        $this->assertDatabaseCount('financial_documents', 2);
        $this->assertDatabaseCount('statement_imports', 2);
        $this->assertDatabaseCount('statement_import_rows', 6);
        $this->assertDatabaseCount('staged_transfer_reconciliations', 1);
        $this->assertDatabaseCount('salary_receipt_allocations', 0);
        $this->assertDatabaseCount('transactions', 0);
    }
}
