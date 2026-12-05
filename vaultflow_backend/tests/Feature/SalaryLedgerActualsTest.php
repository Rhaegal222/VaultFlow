<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Reconciliation\FinancialPostingPort;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\PostingRequest;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\AccountingPeriodVerificationService;
use App\Services\Accounting\EconomicClassificationRegistry;
use App\Services\Accounting\FinancialAnalyticsService;
use App\Services\Accounting\LedgerJournal;
use App\Services\Accounting\SavingsMeasurementService;
use App\Services\Accounting\RefundLinkRegistry;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\CurrentSalaryReconciliation;
use App\Services\Reconciliation\ReviewedSalaryPayrollLink;
use App\Services\Reconciliation\SalaryObligationRegistry;
use App\Services\Reconciliation\SalaryReceiptAllocation;
use App\Services\Reconciliation\StatementImportApplication;
use App\Services\Reconciliation\StagedTransferReconciliation;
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


    public function test_zero_confirmed_payroll_never_authorizes_cash_and_missing_payroll_stays_unknown(): void
    {
        $owner = User::factory()->create();
        $account = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic zero payroll control', 'type' => 'LIQUIDITY']);
        $movement = $this->bank($owner, $account, '02', '28', '2,21', '5,38', '3,17');
        $journal = app(LedgerJournal::class);
        $journal->post($owner, new ManualLedgerCommand('zero-control-opening', LedgerOperation::Opening,
            $account->id, new MinorAmount(221, 'EUR', 2), '2021-02-01'));

        $registry = new SalaryObligationRegistry();
        $obligations = [];
        foreach (['zero', 'positive'] as $name) {
            $employment = (string) Str::uuid();
            $registry->declareEmployment($owner, $employment, (string) Str::uuid());
            $obligations[$name] = $registry->record($owner, $employment, '2021-01', 'regular',
                317, null, '2021-01-01', 0, 'Synthetic independent expectation');
        }
        Sanctum::actingAs($owner, ['*']);
        $payroll = function (string $name, string $net) use ($owner, $obligations): array {
            $text = "Busta paga\nCompetenza: 01/2021\nDatore di lavoro: Synthetic Employer $name\nTipo retribuzione: ordinaria\nRetribuzione lorda: 4,91\nNetto a pagare: $net";
            $doc = $this->postJson('/api/v1/payslips', ['text' => $text])->assertStatus(202)->json('data.id');
            $this->postJson('/api/v1/documents/'.$doc.'/process')->assertOk();
            $this->postJson('/api/v1/documents/'.$doc.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();

            return (new ReviewedSalaryPayrollLink())->link($owner, $obligations[$name]['obligation_id'],
                $doc, 1, 0, 'EUR', 'Synthetic explicit association');
        };

        $zero = $obligations['zero'];
        $positive = $obligations['positive'];
        $zeroLink = $payroll('zero', '0,00');
        $current = new CurrentSalaryReconciliation();
        $known = $current->forObligation($owner, $zero['obligation_id']);
        $missing = $current->forObligation($owner, $positive['obligation_id']);
        self::assertTrue($known['payroll_available']);
        self::assertSame(0, $known['confirmed_payroll_net_minor']);
        self::assertSame(0, $known['residual_minor']);
        self::assertFalse($missing['payroll_available']);
        self::assertNull($missing['confirmed_payroll_net_minor']);
        self::assertNull($missing['residual_minor']);
        // Matching status vocabulary is deliberately not asserted: its zero-target
        // interpretation is under cross-session review. Cash authority is independent.
        foreach ([$known, $missing] as $projection) {
            self::assertSame([], $projection['allocations']);
            self::assertSame('unknown', $projection['coverage_status']);
            self::assertFalse($projection['overdue']);
        }
        $alloc = new SalaryReceiptAllocation();
        try {
            $alloc->allocate($owner, $zero['obligation_id'], $zero['revision_id'], $zeroLink['id'],
                (string) Str::uuid(), [$movement], 'Synthetic over-capacity attempt');
            self::fail('Zero confirmed payroll authorized a positive receipt.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('salary_receipt_decisions', 0);
            $this->assertDatabaseCount('salary_receipt_allocations', 0);
            $this->assertDatabaseCount('salary_receipt_active', 0);
            $this->assertDatabaseCount('p2_active_movement_reservations', 0);
        }
        try {
            $journal->prepareStatementMovement($owner, $movement, 'zero-control-denied');
            self::fail('Unallocated credit became a canonical posting.');
        } catch (ValidationException $error) {
            self::assertSame(['ledger' => ['Standalone cash movement requires consistent explicit evidence.']], $error->errors());
            $this->assertDatabaseCount('ledger_postings', 1);
            $this->assertDatabaseCount('ledger_posting_sources', 0);
        }

        // A syntactically valid reference is not posting authority. Bypass
        // preparation and reuse the eventual positive control's operation key.
        // The source-authority rejection must precede any digest comparison.
        $port = app(FinancialPostingPort::class);
        $unallocated = new PostingRequest((int) $owner->getKey(), $movement,
            $zero['revision_id'], 'zero-control-positive', hash('sha256', 'Synthetic unallocated command'));
        try {
            $port->post($unallocated);
            self::fail('Direct posting accepted an unallocated positive credit.');
        } catch (ValidationException $error) {
            self::assertSame(['ledger' => ['Standalone cash movement requires consistent explicit evidence.']], $error->errors());
        }
        $this->assertDatabaseCount('salary_receipt_decisions', 0);
        $this->assertDatabaseCount('salary_receipt_allocations', 0);
        $this->assertDatabaseCount('salary_receipt_active', 0);
        $this->assertDatabaseCount('p2_active_movement_reservations', 0);
        $this->assertDatabaseCount('ledger_postings', 1);
        $this->assertDatabaseCount('ledger_posting_sources', 0);
        $this->assertDatabaseCount('transactions', 0);
        self::assertSame(221, $journal->balance($owner, $account->id)->minor);
        self::assertNull(app(FinancialAnalyticsService::class)->actualMonth($owner, [$account->id], '2021-02', 'EUR', 2)['actual']);

        // Positive control: the SAME bank movement is usable after an explicit,
        // separately reviewed positive payroll. Denial must not consume its role.
        $positiveLink = $payroll('positive', '3,17');
        $decision = $alloc->allocate($owner, $positive['obligation_id'], $positive['revision_id'], $positiveLink['id'],
            (string) Str::uuid(), [$movement], 'Synthetic positive control');
        $request = $journal->prepareStatementMovement($owner, $movement, 'zero-control-positive');
        $receipt = $port->post($request);
        $replay = $port->post($request);
        self::assertTrue($replay->replayed);
        self::assertSame($receipt->postingId, $replay->postingId);
        $this->assertDatabaseHas('ledger_postings', ['id' => $receipt->postingId,
            'salary_decision_id' => $decision['id'], 'source_kind' => 'salary_receipt']);
        $this->assertDatabaseCount('ledger_postings', 2);
        $this->assertDatabaseCount('ledger_posting_sources', 1);
        $this->assertDatabaseCount('salary_receipt_active', 1);
        $this->assertDatabaseCount('p2_active_movement_reservations', 1);
        $this->assertDatabaseCount('transactions', 0);
        self::assertSame(538, $journal->balance($owner, $account->id)->minor);
        self::assertSame([], $current->forObligation($owner, $zero['obligation_id'])['allocations']);
        self::assertSame(0, $current->forObligation($owner, $zero['obligation_id'])['residual_minor']);
    }

    public function test_late_split_salary_out_of_order_acquisition_and_scoped_savings(): void
    {
        $this->salaryScenario(false);
    }

    public function test_combined_salary_expense_refund_and_transfer_cold_start(): void
    {
        $this->salaryScenario(true);
    }

    private function salaryScenario(bool $combined): void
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
        if ($combined) {
            $this->combinedMarch($owner, $scope);

            return;
        }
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

    private function stageMarch(User $owner, Asset $account, string $text): array
    {
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('march.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $import = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $account->id);

        return [$doc->id, DB::table('statement_import_rows')->where('statement_import_id', $import->id)
            ->orderBy('booking_date')->pluck('id')->all()];
    }

    private function combinedMarch(User $owner, array $scope): void
    {
        $journal = app(LedgerJournal::class);
        $port = app(FinancialPostingPort::class);
        $verify = app(AccountingPeriodVerificationService::class);
        $analytics = app(FinancialAnalyticsService::class);
        $refundAccount = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic returns account', 'type' => 'LIQUIDITY']);
        $out = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic transfer sender', 'type' => 'LIQUIDITY']);
        $in = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic transfer receiver', 'type' => 'LIQUIDITY']);
        foreach ([[$refundAccount, 841, 'returns'], [$out, 317, 'sender'], [$in, 317, 'receiver']] as [$account, $opening, $key]) {
            $journal->post($owner, new ManualLedgerCommand('open-'.$key, LedgerOperation::Opening,
                $account->id, new MinorAmount($opening, 'EUR', 2), '2021-03-01'));
        }
        // Acquire the transfer destination before the source and verify both independently.
        [$inDoc, $inRows] = $this->stageMarch($owner, $in,
            "BancoPosta\nEstratto conto\nPeriodo: 01/03/2021 - 31/03/2021\nValuta: EUR\nSaldo iniziale: 3,17\nSaldo finale: 3,70\nTotale entrate: 0,53\nTotale uscite: 0,00\n09/03/2021|09/03/2021|Synthetic transfer||0,53");
        [, $outRows] = $this->stageMarch($owner, $out,
            "BancoPosta\nEstratto conto\nPeriodo: 01/03/2021 - 31/03/2021\nValuta: EUR\nSaldo iniziale: 3,17\nSaldo finale: 2,64\nTotale entrate: 0,00\nTotale uscite: 0,53\n08/03/2021|08/03/2021|Synthetic transfer|0,53|");
        (new StagedTransferReconciliation())->confirmExact($owner, $outRows[0], $inRows[0]);
        $transfer = $journal->prepareReconciledTransfer($owner, $outRows[0], 'combined-transfer');
        $port->post($transfer);
        self::assertTrue($port->post($transfer)->replayed);
        self::assertSame(53, $journal->cashInTransit($owner, '2021-03-08', 'EUR', 2)->minor);
        self::assertSame(0, $journal->cashInTransit($owner, '2021-03-09', 'EUR', 2)->minor);
        $verify->closeVerifiedMonth($owner, $out->id, '2021-03', 'sender-mar', 'Synthetic verification');
        $verify->closeVerifiedMonth($owner, $in->id, '2021-03', 'receiver-mar', 'Synthetic verification');

        [, $rows] = $this->stageMarch($owner, $refundAccount,
            "Trade Republic\nStatement\nPeriod: 2021-03-01 - 2021-03-31\nCurrency: EUR\nOpening balance: 8.41\nClosing balance: 6.97\nTotal credits: 0.67\nTotal debits: 2.11\n2021-03-04|card_payment|Synthetic purchase|-2.11|6.30||\n2021-03-22|refund|Synthetic return|0.67|6.97||");
        $expense = $port->post($journal->prepareStatementMovement($owner, $rows[0], 'combined-purchase'));
        $refund = $port->post($journal->prepareStatementMovement($owner, $rows[1], 'combined-return'));
        $decision = app(EconomicClassificationRegistry::class)->manual($owner, $expense->postingId, 0,
            'combined-expense', 'expense', 'Synthetic expense decision');
        $all = [...$scope, $refundAccount->id, $out->id, $in->id];
        $unallocated = $analytics->actualMonth($owner, $all, '2021-03', 'EUR', 2);
        self::assertNull($unallocated['actual']);
        self::assertContains($refundAccount->id.':unqualified_economic_bucket:refund_unallocated', $unallocated['blockers']);
        app(RefundLinkRegistry::class)->link($owner, $refundAccount->id, $refund->postingId, $expense->postingId,
            $decision['id'], 'combined-link', 'Synthetic return decision');
        self::assertNull($analytics->actualMonth($owner, $all, '2021-03', 'EUR', 2)['actual']);
        $verify->closeVerifiedMonth($owner, $refundAccount->id, '2021-03', 'returns-mar', 'Synthetic verification');

        // Independent oracle: external income 739; expense 293+211-67=437; savings 302.
        // Confirmed transfer and opening resources are not economic income or expense.
        $result = $analytics->actualMonth($owner, array_reverse($all), '2021-03', 'EUR', 2);
        self::assertTrue($result['qualified']);
        self::assertSame(['income_minor' => '739', 'net_expense_minor' => '437', 'savings_minor' => '302',
            'savings_rate_percent' => ['numerator' => '30200', 'denominator' => '739']], $result['actual']);
        self::assertSame(5, count($result['accounts']));
        foreach ($result['accounts'] as $covered) {
            self::assertSame('complete', $covered['coverage']['posted']['status']);
        }
        self::assertSame(697, $journal->balance($owner, $refundAccount->id)->minor);
        self::assertSame(264, $journal->balance($owner, $out->id)->minor);
        self::assertSame(370, $journal->balance($owner, $in->id)->minor);
        // The extra accounts were not observed in February: never impute zero for that scope.
        $sample = app(SavingsMeasurementService::class)->measure($owner, $all, '2021-01', '2021-03', 3, 'EUR', 2);
        self::assertSame(1, $sample['sample_count']);
        self::assertSame(['2021-03'], array_column($sample['sample'], 'month'));
        self::assertSame(['numerator' => '302', 'denominator' => '1'], $sample['measured_monthly_savings_minor']);
        $historic = $verify->snapshot($owner, $out->id, '2021-03');
        DB::statement('SET CONSTRAINTS ledger_canonical_sources_required IMMEDIATE');
        DB::table('financial_documents')->where('id', $inDoc)->update(['status' => 'pending']);
        self::assertNull($analytics->actualMonth($owner, $all, '2021-03', 'EUR', 2)['actual']);
        self::assertSame($historic, $verify->snapshot($owner, $out->id, '2021-03'));
        self::assertSame(264, $journal->balance($owner, $out->id)->minor);
        self::assertSame(370, $journal->balance($owner, $in->id)->minor);
        $this->assertDatabaseCount('ledger_period_verifications', 7);
        $this->assertDatabaseCount('ledger_refund_links', 1);
        $this->assertDatabaseCount('transactions', 0);
    }
}
