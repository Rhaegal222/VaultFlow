<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Contracts\Reconciliation\FinancialPostingPort;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\AccountingPeriodService;
use App\Services\Accounting\AccountingPeriodVerificationService;
use App\Services\Accounting\LedgerJournal;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class AccountingPeriodVerificationTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(int $opening = 437, string $end = '2024-02-29', bool $post = true): array
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic statement account', 'type' => 'LIQUIDITY']);
        $text = "Trade Republic\nStatement\nPeriod: 2024-02-01 - $end\nCurrency: EUR\nOpening balance: 4.37\nClosing balance: 3.56\nTotal credits: 0.00\nTotal debits: 0.81\n2024-02-12|card_payment|Synthetic payment|-0.81|3.56||";
        $doc = app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('cash.txt', $text));
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $import = app(StatementImportApplication::class)->import($owner, $doc->id, 1, $asset->id);
        $row = DB::table('statement_import_rows')->where('statement_import_id', $import->id)->value('id');
        $journal = app(LedgerJournal::class);
        $journal->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening, $asset->id, new MinorAmount($opening, 'EUR', 2), '2024-02-01'));
        if ($post) {
            app(FinancialPostingPort::class)->post($journal->prepareStatementMovement($owner, $row, 'payment'));
        }

        return [$owner, $asset, $doc->id, $row];
    }

    public function test_complete_month_is_verified_with_immutable_evidence_and_replay(): void
    {
        [$owner, $asset, $doc, $row] = $this->fixture();
        $service = app(AccountingPeriodVerificationService::class);
        $receipt = $service->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification');
        self::assertSame('complete_at_verification', $receipt['coverage']);
        self::assertSame('owner_declared', $receipt['account_binding']);
        self::assertSame(437, $receipt['evidence']['opening_minor']);
        self::assertSame(356, $receipt['evidence']['closing_minor']);
        self::assertArrayHasKey($row, $receipt['evidence']['movement_postings']);
        self::assertSame($receipt, $service->snapshot($owner, $asset->id, '2024-02'));
        self::assertTrue($service->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification')['replayed']);
        DB::table('financial_documents')->where('id', $doc)->update(['status' => 'pending']);
        self::assertSame($receipt, $service->snapshot($owner, $asset->id, '2024-02'));
        $this->expectException(ValidationException::class);
        $service->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification');
    }

    public function test_missing_coverage_or_balance_or_posting_rolls_back_new_closure(): void
    {
        foreach ([[437, '2024-02-28', true], [438, '2024-02-29', true], [437, '2024-02-29', false]] as [$opening, $end, $post]) {
            [$owner, $asset] = $this->fixture($opening, $end, $post);
            try {
                app(AccountingPeriodVerificationService::class)->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification');
                self::fail('Incomplete evidence accepted.');
            } catch (ValidationException) {
                self::assertNull(app(AccountingPeriodService::class)->snapshot($owner, $asset->id, '2024-02'));
                $this->assertDatabaseCount('ledger_period_verifications', 0);
            }
        }
    }

    public function test_matching_totals_do_not_replace_source_identity_and_existing_closure_is_not_mutated(): void
    {
        [$owner, $asset] = $this->fixture(437, '2024-02-29', false);
        app(LedgerJournal::class)->post($owner, new ManualLedgerCommand('manual', LedgerOperation::Withdrawal,
            $asset->id, new MinorAmount(81, 'EUR', 2), '2024-02-12'));
        $period = app(AccountingPeriodService::class);
        $closed = $period->closeJournalMonth($owner, $asset->id, '2024-02', 'close', 'Synthetic close');
        try {
            app(AccountingPeriodVerificationService::class)->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification');
            self::fail('Matching but unlinked totals accepted.');
        } catch (ValidationException) {
            self::assertSame($closed, $period->snapshot($owner, $asset->id, '2024-02'));
            $this->assertDatabaseCount('ledger_period_verifications', 0);
        }
    }

    public function test_existing_closure_can_be_attested_without_mutation_and_foreign_read_denied(): void
    {
        [$owner, $asset] = $this->fixture();
        $period = app(AccountingPeriodService::class);
        $closed = $period->closeJournalMonth($owner, $asset->id, '2024-02', 'close', 'Synthetic close');
        $service = app(AccountingPeriodVerificationService::class);
        $verified = $service->closeVerifiedMonth($owner, $asset->id, '2024-02', 'verify', 'Synthetic verification');
        self::assertSame($closed['id'], $verified['closure_id']);
        self::assertSame($closed, $period->snapshot($owner, $asset->id, '2024-02'));
        try {
            DB::transaction(fn () => DB::table('ledger_period_verifications')->where('id', $verified['id'])->delete());
            self::fail('Verification deletion accepted.');
        } catch (\Illuminate\Database\QueryException $error) {
            self::assertSame('23514', $error->errorInfo[0]);
        }
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $service->snapshot(User::factory()->create(), $asset->id, '2024-02');
    }
}
