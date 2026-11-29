<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Reconciliation\FinancialPostingPort;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\AccountingPeriodVerificationService;
use App\Services\Accounting\EconomicClassificationRegistry;
use App\Services\Accounting\FinancialAnalyticsService;
use App\Services\Accounting\LedgerJournal;
use App\Services\Accounting\SavingsMeasurementService;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\CurrentSalaryReconciliation;
use App\Services\Reconciliation\ReviewedSalaryPayrollLink;
use App\Services\Reconciliation\SalaryObligationRegistry;
use App\Services\Reconciliation\SalaryReceiptAllocation;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class SalaryLedgerActualsTest extends TestCase
{
    use RefreshDatabase;

    private function bank(User $owner, Asset $account, string $month, string $end, string $opening, string $closing, string $credit): string
    {
        $text = "BancoPosta\nEstratto conto\nPeriodo: 01/$month/2021 - $end/$month/2021\nValuta: EUR\nSaldo iniziale: $opening\nSaldo finale: $closing\nTotale entrate: $credit\nTotale uscite: 0,00\n12/$month/2021|12/$month/2021|Synthetic receipt||$credit";
        $upload = fn () => app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('bank.txt', $text));
        $doc = $upload();
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $import = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $account->id);
        self::assertSame($doc->id, $upload()->id);
        self::assertTrue(app(StatementImportApplication::class)->import($owner, $doc->id, 1, $account->id)->replayed);

        return DB::table('statement_import_rows')->where('statement_import_id', $import->id)->value('id');
    }

    private function expense(User $owner, Asset $account, string $month, string $end, string $opening, string $closing, string $debit): string
    {
        $text = "Trade Republic\nStatement\nPeriod: 2021-$month-01 - 2021-$month-$end\nCurrency: EUR\nOpening balance: $opening\nClosing balance: $closing\nTotal credits: 0.00\nTotal debits: $debit\n2021-$month-17|card_payment|Synthetic mixed sample debit|-$debit|$closing||";
        $document = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('expense.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $document->id);
        app(DocumentReviewService::class)->decide($owner, $document->id, 1, 'confirm');
        $import = app(StatementImportApplication::class)->import($owner, $document->id, 1, $account->id);
        $row = DB::table('statement_import_rows')->where('statement_import_id', $import->id)->value('id');
        $posting = app(FinancialPostingPort::class)->post(app(LedgerJournal::class)->prepareStatementMovement($owner, $row, 'expense-'.$month));
        app(EconomicClassificationRegistry::class)->manual($owner, $posting->postingId, 0,
            'classify-'.$month, 'expense', 'Synthetic expense decision');

        return $document->id;
    }

    public function test_late_split_salary_out_of_order_acquisition_and_scoped_savings(): void
    {
        $this->assertDatabaseCount('financial_documents', 0);
        $this->assertDatabaseCount('ledger_postings', 0);
        $owner = User::factory()->create();
        $account = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic payroll cash', 'type' => 'LIQUIDITY']);
        // Independent oracle: 213 + 481 + 739 = 1433 minor units.
        $later = $this->bank($owner, $account, '03', '31', '6,94', '14,33', '7,39');
        $first = $this->bank($owner, $account, '02', '28', '2,13', '6,94', '4,81');
        $journal = app(LedgerJournal::class);
        $journal->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening, $account->id, new MinorAmount(213, 'EUR', 2), '2021-02-01'));
        try {
            $journal->prepareStatementMovement($owner, $first, 'unreviewed');
            self::fail('Unreviewed credit accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('ledger_postings', 1);
        }
        $registry = new SalaryObligationRegistry();
        $employment = (string) Str::uuid();
        $registry->declareEmployment($owner, $employment, (string) Str::uuid());
        $obligation = $registry->record($owner, $employment, '2021-01', 'regular', 1220, '2021-02-05', '2021-01-01', 0, 'Synthetic obligation');
        Sanctum::actingAs($owner, ['*']);
        $doc = $this->postJson('/api/v1/payslips', ['text' => "Busta paga\nCompetenza: 01/2021\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 19,73\nNetto a pagare: 12,20"])->assertStatus(202)->json('data.id');
        $this->postJson('/api/v1/documents/'.$doc.'/process')->assertOk();
        $this->postJson('/api/v1/documents/'.$doc.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        $link = (new ReviewedSalaryPayrollLink())->link($owner, $obligation['obligation_id'], $doc, 1, 0, 'EUR', 'Synthetic payroll review');
        $alloc = new SalaryReceiptAllocation();
        $current = new CurrentSalaryReconciliation();
        $port = app(FinancialPostingPort::class);
        $verify = app(AccountingPeriodVerificationService::class);
        $analytics = app(FinancialAnalyticsService::class);
        $d1 = $alloc->allocate($owner, $obligation['obligation_id'], $obligation['revision_id'], $link['id'], (string) Str::uuid(), [$first], 'Synthetic first receipt');
        self::assertSame('partial', $current->forObligation($owner, $obligation['obligation_id'])['matching_status']);
        $req = $journal->prepareStatementMovement($owner, $first, 'first');
        $receipt = $port->post($req);
        self::assertTrue($port->post($req)->replayed);
        $this->assertDatabaseHas('ledger_postings', ['id' => $receipt->postingId, 'salary_decision_id' => $d1['id'], 'source_kind' => 'salary_receipt']);
        $verify->closeVerifiedMonth($owner, $account->id, '2021-02', 'feb', 'Synthetic verification');
        self::assertSame('481', $analytics->actualMonth($owner, [$account->id], '2021-02', 'EUR', 2)['actual']['income_minor']);
        $alloc->allocate($owner, $obligation['obligation_id'], $obligation['revision_id'], $link['id'], (string) Str::uuid(), [$later], 'Synthetic late receipt');
        self::assertSame('matched', $current->forObligation($owner, $obligation['obligation_id'])['matching_status']);
        $port->post($journal->prepareStatementMovement($owner, $later, 'later'));
        $verify->closeVerifiedMonth($owner, $account->id, '2021-03', 'mar', 'Synthetic verification');
        self::assertNull($analytics->actualMonth($owner, [$account->id], '2021-01', 'EUR', 2)['actual']);
        self::assertSame(694, $journal->balance($owner, $account->id, '2021-02-28')->minor);
        self::assertSame(1433, $journal->balance($owner, $account->id)->minor);
        $sample = app(SavingsMeasurementService::class)->measure($owner, [$account->id], '2021-01', '2021-03', 3, 'EUR', 2);
        self::assertSame(2, $sample['sample_count']);
        self::assertSame(['numerator' => '1220', 'denominator' => '2'], $sample['measured_monthly_savings_minor']);
        self::assertSame(['numerator' => '122000', 'denominator' => '1220'], $sample['weighted_savings_rate_percent']);
        self::assertSame(['2021-01'], array_column($sample['excluded'], 'month'));
        // Independent mixed-scope oracle: 481-127=354, 739-293=446, total 800/2.
        // Expense account openings are prior resources, not new income.
        $spending = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic spending cash', 'type' => 'LIQUIDITY']);
        $journal->post($owner, new ManualLedgerCommand('open-expenses', LedgerOperation::Opening, $spending->id,
            new MinorAmount(983, 'EUR', 2), '2021-02-01'));
        $this->expense($owner, $spending, '02', '28', '9.83', '8.56', '1.27');
        $this->expense($owner, $spending, '03', '31', '8.56', '5.63', '2.93');
        $scope = [$account->id, $spending->id];
        $unverified = $analytics->actualMonth($owner, $scope, '2021-02', 'EUR', 2);
        self::assertNull($unverified['actual']);
        $verify->closeVerifiedMonth($owner, $spending->id, '2021-02', 'spending-feb', 'Synthetic verification');
        $verify->closeVerifiedMonth($owner, $spending->id, '2021-03', 'spending-mar', 'Synthetic verification');
        $mixed = app(SavingsMeasurementService::class)->measure($owner, $scope, '2021-01', '2021-03', 3, 'EUR', 2);
        self::assertSame(2, $mixed['sample_count']);
        self::assertSame(['numerator' => '800', 'denominator' => '2'], $mixed['measured_monthly_savings_minor']);
        self::assertSame(['numerator' => '80000', 'denominator' => '1220'], $mixed['weighted_savings_rate_percent']);
        self::assertSame(['2021-03', '2021-02'], array_column($mixed['sample'], 'month'));
        self::assertSame('446', $mixed['sample'][0]['actual']['savings_minor']);
        self::assertSame('354', $mixed['sample'][1]['actual']['savings_minor']);
        foreach ($mixed['sample'] as $month) {
            foreach ($month['accounts'] as $covered) {
                self::assertSame('complete', $covered['coverage']['posted']['status']);
            }
        }
        self::assertSame(563, $journal->balance($owner, $spending->id)->minor);
        self::assertSame('not_proven_invalidated', $journal->correctionStatus($owner, $receipt->postingId)['status']);
        DB::statement('SET CONSTRAINTS ledger_canonical_sources_required IMMEDIATE');
        $alloc->reverse($owner, $d1['id'], 'Synthetic correction of reviewed receipt');
        self::assertNull($analytics->actualMonth($owner, [$account->id], '2021-02', 'EUR', 2)['actual']);
        self::assertSame('review_required', $verify->currentVerification($owner, $account->id, '2021-02')['current_validity']);
        self::assertSame(1433, $journal->balance($owner, $account->id)->minor);
        self::assertSame('requires_classification_review', $journal->correctionStatus($owner, $receipt->postingId)['status']);
        $stale = $analytics->actualMonth($owner, $scope, '2021-02', 'EUR', 2);
        self::assertNull($stale['actual']);
        $salaryAccount = collect($stale['accounts'])->firstWhere('asset_id', $account->id);
        self::assertNull($salaryAccount['coverage']['posted']);
        try {
            $journal->reverseInvalidated($owner, $receipt->postingId, 'unsafe-salary-reversal', '2021-04-01', 'Synthetic allocation-only reversal');
            self::fail('Allocation revocation alone authorized cash reversal.');
        } catch (ValidationException) {
            self::assertSame(1433, $journal->balance($owner, $account->id)->minor);
        }
        $this->assertDatabaseCount('ledger_postings', 6);
        $this->assertDatabaseCount('ledger_period_verifications', 4);
        $this->assertDatabaseCount('transactions', 0);
        // Test-only hard invalidation of the previously posted bank evidence.
        // This is distinct from merely revoking the salary allocation above.
        $bankDocument = DB::table('statement_import_rows as r')
            ->join('statement_imports as i', 'i.id', '=', 'r.statement_import_id')
            ->where('r.id', $first)->value('i.financial_document_id');
        DB::table('financial_documents')->where('id', $bankDocument)->update(['status' => 'pending']);
        self::assertSame(['status' => 'requires_correction', 'correction_id' => null, 'basis' => 'source_invalidated'],
            $journal->correctionStatus($owner, $receipt->postingId));
        try {
            $journal->reverseInvalidated($owner, $receipt->postingId, 'closed-correction', '2021-02-28', 'Synthetic source correction');
            self::fail('Closed month accepted correction.');
        } catch (ValidationException) {
            self::assertSame(1433, $journal->balance($owner, $account->id)->minor);
        }
        $historical = $verify->snapshot($owner, $account->id, '2021-02');
        $correction = $journal->reverseInvalidated($owner, $receipt->postingId, 'source-correction', '2021-04-01', 'Synthetic source correction');
        self::assertTrue($journal->reverseInvalidated($owner, $receipt->postingId, 'source-correction', '2021-04-01', 'Synthetic source correction')->replayed);
        $this->assertDatabaseHas('ledger_postings', ['id' => $correction->postingId,
            'reversal_of' => $receipt->postingId, 'correction_basis' => 'source_invalidated',
            'correction_source_id' => $first, 'delta_minor' => -481, 'booked_on' => '2021-04-01',
            'effective_on' => '2021-02-12']);
        self::assertSame(['status' => 'corrected', 'correction_id' => $correction->postingId, 'basis' => 'source_invalidated'],
            $journal->correctionStatus($owner, $receipt->postingId));
        self::assertSame(694, $journal->balance($owner, $account->id, '2021-02-28')->minor);
        self::assertSame(1433, $journal->balance($owner, $account->id, '2021-03-31')->minor);
        self::assertSame(952, $journal->balance($owner, $account->id, '2021-04-01')->minor);
        self::assertSame($historical, $verify->snapshot($owner, $account->id, '2021-02'));
        self::assertNull($analytics->actualMonth($owner, $scope, '2021-04', 'EUR', 2)['actual']);
        $this->assertDatabaseCount('ledger_postings', 7);
        $this->assertDatabaseCount('ledger_period_verifications', 4);
        $this->expectException(ValidationException::class);
        $port->post($req);
    }
}
