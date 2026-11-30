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
use Illuminate\Support\Str;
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
        [$salaryCredit, , $debit] = $this->stage($owner, $a, $textA);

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

        // Late payroll follows the bank evidence; an expectation is not cash.
        $salary = '/api/v1/documents/reconciliation/salary';
        $employment = (string) Str::uuid();
        $this->postJson($salary.'/employments', ['employment_id' => $employment,
            'employer_id' => (string) Str::uuid()])->assertOk();
        $declare = ['employment_id' => $employment, 'payment_kind' => 'regular',
            'expected_net_minor' => null, 'due_date' => null, 'expected_version' => 0,
            'reason' => 'Synthetic unknown expectation'];
        $april = $this->postJson($salary.'/obligations', $declare + [
            'competence_month' => '2016-04', 'effective_on' => '2016-04-01'])->assertOk()->json('data');
        $mayObligation = $this->postJson($salary.'/obligations', $declare + [
            'competence_month' => '2016-05', 'effective_on' => '2016-05-01'])->assertOk()->json('data');
        $aprilUrl = $salary.'/'.$april['obligation_id'];
        $mayUrl = $salary.'/'.$mayObligation['obligation_id'];
        $unknown = $this->getJson($aprilUrl)->assertOk()
            ->assertJsonPath('data.expected_net_minor', null)->assertJsonPath('data.confirmed_payroll_net_minor', null)
            ->assertJsonPath('data.residual_minor', null)->assertJsonPath('data.coverage_status', 'unknown')
            ->assertJsonPath('data.overdue', false)->json('data');
        $this->getJson($mayUrl)->assertOk()->assertJsonPath('data.matching_status', 'unmatched')
            ->assertJsonPath('data.confirmed_payroll_net_minor', null)->assertJsonPath('data.allocated_minor', 0)
            ->assertJsonPath('data.residual_minor', null);

        $submission = ['text' => "Busta paga\nCompetenza: 05/2016\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 10,43\nNetto a pagare: 8,75"];
        $payroll = $this->postJson('/api/v1/payslips', $submission)->assertStatus(202)
            ->assertJsonPath('data.status', 'received')->json('data.id');
        $docUrl = '/api/v1/documents/'.$payroll;
        $linkInput = ['document_id' => $payroll, 'revision' => 1, 'expected_version' => 0,
            'declared_currency' => 'EUR', 'reason' => 'Synthetic May association'];
        $this->postJson($docUrl.'/process')->assertOk()->assertJsonPath('data.status', 'requires_review');
        $this->postJson($mayUrl.'/link-payroll', $linkInput)->assertUnprocessable();
        $this->postJson($docUrl.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        $this->postJson($aprilUrl.'/link-payroll', $linkInput)->assertUnprocessable();
        $link = $this->postJson($mayUrl.'/link-payroll', $linkInput)->assertOk()
            ->assertJsonPath('data.replayed', false)->json('data.id');
        $this->postJson($mayUrl.'/link-payroll', $linkInput)->assertOk()
            ->assertJsonPath('data.id', $link)->assertJsonPath('data.replayed', true);
        $this->postJson('/api/v1/payslips', $submission)->assertStatus(202)->assertJsonPath('data.id', $payroll);
        $this->getJson($mayUrl)->assertOk()->assertJsonPath('data.confirmed_payroll_net_minor', 875)
            ->assertJsonPath('data.allocated_minor', 0)->assertJsonPath('data.residual_minor', 875);

        $allocation = ['revision_id' => $mayObligation['revision_id'], 'payroll_link_id' => $link,
            'operation_id' => (string) Str::uuid(), 'movement_ids' => [$salaryCredit],
            'reason' => 'Synthetic May receipt review'];
        $this->postJson($mayUrl.'/allocate', array_replace($allocation, ['movement_ids' => [$credit]]))
            ->assertUnprocessable(); // Existing transfer leg cannot become salary.
        $decision = $this->postJson($mayUrl.'/allocate', $allocation)->assertOk()
            ->assertJsonPath('data.allocated_minor', 875)->assertJsonPath('data.replayed', false)->json('data.id');
        $this->postJson($mayUrl.'/allocate', $allocation)->assertOk()
            ->assertJsonPath('data.id', $decision)->assertJsonPath('data.replayed', true);
        // The ten requests to the shared salary throttle are exhausted.
        // Preserve the actual middleware and test its boundary before the
        // domain duplicate check in the next permitted window.
        $duplicate = array_replace($allocation, ['operation_id' => (string) Str::uuid()]);
        $this->postJson($mayUrl.'/allocate', $duplicate)->assertStatus(429);
        $this->travel(61)->seconds();
        $this->postJson($mayUrl.'/allocate', $duplicate)->assertUnprocessable();
        $this->getJson($mayUrl)->assertOk()->assertJsonPath('data.matching_status', 'matched')
            ->assertJsonPath('data.expected_net_minor', null)->assertJsonPath('data.confirmed_payroll_net_minor', 875)
            ->assertJsonPath('data.allocated_minor', 875)->assertJsonPath('data.residual_minor', 0)
            ->assertJsonPath('data.allocations.0.movement_id', $salaryCredit)
            ->assertJsonPath('data.allocations.0.decision_id', $decision)
            ->assertJsonPath('data.coverage_status', 'unknown');
        self::assertSame($unknown, $this->getJson($aprilUrl)->assertOk()->json('data'));
        $this->assertDatabaseCount('salary_receipt_decisions', 1);
        $this->assertDatabaseCount('salary_receipt_active', 1);

        // A separate explicit withdrawal changes allocation evidence only.
        // It is not the authorized bank-source invalidation / ledger correction in A5.
        $reverse = $salary.'/allocations/'.$decision.'/reverse';
        $reason = ['reason' => 'Synthetic allocation withdrawal'];
        $reversal = $this->postJson($reverse, $reason)->assertOk()
            ->assertJsonPath('data.replayed', false)->json('data.id');
        $this->postJson($reverse, $reason)->assertOk()->assertJsonPath('data.id', $reversal)
            ->assertJsonPath('data.replayed', true);
        $this->postJson($mayUrl.'/allocate', $allocation)->assertUnprocessable();
        $this->getJson($mayUrl)->assertOk()->assertJsonPath('data.matching_status', 'unmatched')
            ->assertJsonPath('data.allocated_minor', 0)->assertJsonPath('data.residual_minor', 875);
        self::assertSame($projection, (new CanonicalStatementMovements())->forOwner($owner));
        self::assertSame($full, $this->postJson($path, $may)->assertOk()->json('data'));
        self::assertSame('0.00', $a->refresh()->balance);
        self::assertSame('0.00', $b->refresh()->balance);
        $this->assertDatabaseHas('salary_receipt_allocations', ['decision_id' => $decision,
            'movement_id' => $salaryCredit, 'amount_minor' => 875]);
        $this->assertDatabaseCount('salary_receipt_reversals', 1);
        $this->assertDatabaseCount('salary_receipt_active', 0);
        $this->assertDatabaseCount('salary_receipt_decisions', 1);
        $this->assertDatabaseCount('salary_payroll_links', 1);
        $this->assertDatabaseCount('payslips', 0);

        $foreign = User::factory()->create();
        Sanctum::actingAs($foreign, ['*']);
        $this->postJson($path, $scope)->assertUnprocessable();
        $this->getJson($mayUrl)->assertUnprocessable();
        $this->postJson($mayUrl.'/allocate', $allocation)->assertUnprocessable();
        $this->postJson($reverse, $reason)->assertUnprocessable();
        $this->assertDatabaseCount('financial_documents', 3);
        $this->assertDatabaseCount('statement_imports', 2);
        $this->assertDatabaseCount('statement_import_rows', 6);
        $this->assertDatabaseCount('staged_transfer_reconciliations', 1);
        $this->assertDatabaseCount('salary_receipt_allocations', 1);
        $this->assertDatabaseCount('transactions', 0);
    }
}
