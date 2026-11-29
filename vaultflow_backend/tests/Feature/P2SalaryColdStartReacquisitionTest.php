<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Reconciliation\DateRange;
use App\Models\Asset;
use App\Models\User;
use App\Services\Documents\DocumentIngestionService;
use App\Services\Documents\DocumentProcessingService;
use App\Services\Documents\DocumentReviewService;
use App\Services\Reconciliation\CurrentSalaryReconciliation;
use App\Services\Reconciliation\ReviewedSalaryPayrollLink;
use App\Services\Reconciliation\SalaryObligationRegistry;
use App\Services\Reconciliation\SalaryReceiptAllocation;
use App\Services\Reconciliation\StatementCompletenessService;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** C73 P2-C04: late historical payroll, missing evidence and reviewed corrections. */
final class P2SalaryColdStartReacquisitionTest extends TestCase
{
    use RefreshDatabase;

    private function payroll(User $owner, string $month, string $net): string
    {
        Sanctum::actingAs($owner, ['*']);
        $text = "Busta paga\nCompetenza: $month/2018\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 94,52\nNetto a pagare: $net";
        $doc = $this->postJson('/api/v1/payslips', ['text' => $text])->assertStatus(202)->json('data.id');
        $this->postJson('/api/v1/documents/'.$doc.'/process')->assertOk();
        $this->postJson('/api/v1/documents/'.$doc.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        $this->postJson('/api/v1/payslips', ['text' => $text])->assertStatus(202)->assertJsonPath('data.id', $doc);
        return $doc;
    }

    private function bank(User $owner, Asset $account, string $period, string $opening, string $closing, string $income, string $rows): array
    {
        $text = "BancoPosta\nEstratto conto\nPeriodo: $period\nValuta: EUR\nSaldo iniziale: $opening\nSaldo finale: $closing\nTotale entrate: $income\nTotale uscite: 0,00\n$rows";
        $upload = fn () => app(DocumentIngestionService::class)->ingest($owner, UploadedFile::fake()->createWithContent('historical-bank.txt', $text));
        $doc = $upload();
        app(DocumentProcessingService::class)->process($owner, $doc->id);
        app(DocumentReviewService::class)->decide($owner, $doc->id, 1, 'confirm');
        $service = new StatementImportApplication();
        $batch = $service->import($owner, $doc->id, 1, $account->id);
        $this->assertFalse($batch->replayed);
        $this->assertSame($doc->id, $upload()->id);
        $replay = $service->import($owner, $doc->id, 1, $account->id);
        $this->assertTrue($replay->replayed);
        $this->assertSame($batch->id, $replay->id);
        return DB::table('statement_import_rows')->where('statement_import_id', $batch->id)->orderBy('source_row')->pluck('id')->all();
    }

    public function test_late_split_salary_and_corrected_payroll_reacquired_without_development_data(): void
    {
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        foreach (['financial_documents', 'document_extractions', 'document_reviews', 'salary_employments',
            'salary_obligations', 'salary_obligation_revisions', 'salary_payroll_links', 'salary_receipt_decisions',
            'salary_receipt_allocations', 'salary_receipt_active', 'salary_receipt_reversals',
            'statement_imports', 'statement_import_rows', 'transactions', 'payslips', 'assets', 'jobs'] as $table) {
            $this->assertDatabaseCount($table, 0);
        }

        $owner = User::factory()->create();
        $account = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic payroll account', 'type' => 'LIQUIDITY', 'balance' => '0.00']);
        $registry = new SalaryObligationRegistry();
        $employment = (string) Str::uuid();
        $employer = (string) Str::uuid();
        $registry->declareEmployment($owner, $employment, $employer);
        $registry->declareEmployment($owner, $employment, $employer);
        $jan = $registry->record($owner, $employment, '2018-01', 'regular', 6400, '2018-02-05', '2018-01-01', 0, 'Synthetic initial expectation');
        $feb = $registry->record($owner, $employment, '2018-02', 'regular', null, null, '2018-02-01', 0, 'Synthetic missing evidence');
        $mar = $registry->record($owner, $employment, '2018-03', 'regular', null, '2018-04-05', '2018-03-01', 0, 'Synthetic unknown expectation');
        $this->assertTrue($registry->record($owner, $employment, '2018-01', 'regular', 6400, '2018-02-05', '2018-01-01', 0, 'Synthetic initial expectation')['replayed']);
        $current = new CurrentSalaryReconciliation();
        $read = fn (array $obligation) => $current->forObligation($owner, $obligation['obligation_id']);
        $unknown = $read($feb);
        $this->assertNull($unknown['expected_net_minor']);
        $this->assertNull($unknown['confirmed_payroll_net_minor']);
        $this->assertNull($unknown['residual_minor']);
        $this->assertSame('unknown', $unknown['coverage_status']);
        $this->assertFalse($unknown['overdue']);
        $this->assertSame('past_due', $read($jan)['due_status']);
        $this->assertFalse($read($jan)['overdue']);

        // Bank evidence acquired out of chronological order, before either payslip.
        [$lateJan, $marchCredit] = $this->bank($owner, $account, '01/04/2018 - 30/04/2018', '24,36', '110,46', '86,10',
            "03/04/2018|03/04/2018|Synthetic balance of salary||38,81\n06/04/2018|06/04/2018|Synthetic March receipt||47,29");
        [$firstJan] = $this->bank($owner, $account, '01/03/2018 - 31/03/2018', '0,00', '24,36', '24,36',
            '12/03/2018|12/03/2018|Synthetic salary installment||24,36');
        $range = new DateRange('2018-01-01', '2018-04-30');
        $coverage = (new StatementCompletenessService())->evaluate($owner, $range, [$account->id]);
        $this->assertSame('partial', $coverage['resolved_status']);
        $this->assertEquals([new DateRange('2018-01-01', '2018-02-28')], $coverage['accounts'][$account->id]['source']['missing']);
        $this->assertNull($coverage['posted_status']);
        $this->assertNull($read($jan)['confirmed_payroll_net_minor']);
        $this->assertSame(0, $read($jan)['allocated_minor']);

        $linker = new ReviewedSalaryPayrollLink();
        $allocate = new SalaryReceiptAllocation();
        $marchDoc = $this->payroll($owner, '03', '47,29');
        $marchLink = $linker->link($owner, $mar['obligation_id'], $marchDoc, 1, 0, 'EUR', 'Synthetic March association');
        $marchReceipt = $allocate->allocate($owner, $mar['obligation_id'], $mar['revision_id'], $marchLink['id'], (string) Str::uuid(), [$marchCredit], 'Synthetic March receipt review');
        $this->assertSame(4729, $marchReceipt['allocated_minor']);
        $this->assertSame('matched', $read($mar)['matching_status']);
        $this->assertNull($read($mar)['expected_net_minor']);
        $this->assertNull($read($mar)['payroll_expected_difference_minor']);

        $janDoc = $this->payroll($owner, '01', '63,17');
        $janLink = $linker->link($owner, $jan['obligation_id'], $janDoc, 1, 0, 'EUR', 'Synthetic January association');
        $this->assertTrue($linker->link($owner, $jan['obligation_id'], $janDoc, 1, 0, 'EUR', 'Synthetic January association')['replayed']);
        $key = (string) Str::uuid();
        $first = $allocate->allocate($owner, $jan['obligation_id'], $jan['revision_id'], $janLink['id'], $key, [$firstJan], 'Synthetic first installment');
        $this->assertSame(2436, $first['allocated_minor']);
        $this->assertSame('partial', $read($jan)['matching_status']);
        $this->assertSame(3881, $read($jan)['residual_minor']);
        $this->assertSame(-83, $read($jan)['payroll_expected_difference_minor']);
        $this->assertSame($first['id'], $allocate->allocate($owner, $jan['obligation_id'], $jan['revision_id'], $janLink['id'], $key, [$firstJan], 'Synthetic first installment')['id']);
        $last = $allocate->allocate($owner, $jan['obligation_id'], $jan['revision_id'], $janLink['id'], (string) Str::uuid(), [$lateJan], 'Synthetic late installment');
        $this->assertSame(3881, $last['allocated_minor']);
        $this->assertSame('matched', $read($jan)['matching_status']);
        $this->assertSame(6317, $read($jan)['allocated_minor']);
        $this->assertSame(0, $read($jan)['residual_minor']);
        $this->assertSame('unknown', $read($jan)['coverage_status']);
        $this->assertFalse($read($jan)['overdue']);
        $this->assertSame($unknown, $read($feb));

        // Later corrected payslip is a separate reviewed source and link version.
        // Old allocations must be reviewed again, not silently moved to the new source.
        $corrected = $this->payroll($owner, '01', '65,17');
        $newLink = $linker->link($owner, $jan['obligation_id'], $corrected, 1, 1, 'EUR', 'Synthetic corrected January association');
        $this->assertSame(2, $newLink['version']);
        $stale = $read($jan);
        $this->assertSame('requires_review', $stale['matching_status']);
        $this->assertSame(6517, $stale['confirmed_payroll_net_minor']);
        $this->assertNull($stale['allocated_minor']);
        $this->assertNull($stale['residual_minor']);
        foreach ([$first['id'], $last['id']] as $id) {
            $this->assertFalse($allocate->reverse($owner, $id, 'Synthetic correction reversal')['replayed']);
            $this->assertTrue($allocate->reverse($owner, $id, 'Synthetic correction reversal')['replayed']);
        }
        $replacement = $allocate->allocate($owner, $jan['obligation_id'], $jan['revision_id'], $newLink['id'], (string) Str::uuid(), [$lateJan, $firstJan], 'Synthetic reviewed reassociation');
        $this->assertSame(6317, $replacement['allocated_minor']);
        $this->assertSame('partial', $read($jan)['matching_status']);
        $this->assertSame(200, $read($jan)['residual_minor']);
        $this->assertSame(117, $read($jan)['payroll_expected_difference_minor']);
        $this->assertSame('matched', $read($mar)['matching_status']);
        $this->assertSame($unknown, $read($feb));
        $this->assertDatabaseHas('salary_payroll_links', ['id' => $janLink['id'], 'net_minor' => 6317]);
        $this->assertDatabaseHas('salary_payroll_links', ['id' => $newLink['id'], 'net_minor' => 6517]);

        $other = User::factory()->create();
        try {
            $current->forObligation($other, $jan['obligation_id']);
            $this->fail('Foreign salary evidence exposed.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('salary_receipt_decisions', 4);
        }
        $this->assertDatabaseCount('salary_employments', 1);
        $this->assertDatabaseCount('salary_obligations', 3);
        $this->assertDatabaseCount('salary_obligation_revisions', 3);
        $this->assertDatabaseCount('salary_payroll_links', 3);
        $this->assertDatabaseCount('salary_receipt_allocations', 5);
        $this->assertDatabaseCount('salary_receipt_active', 3);
        $this->assertDatabaseCount('salary_receipt_reversals', 2);
        $this->assertDatabaseCount('financial_documents', 5);
        $this->assertDatabaseCount('statement_imports', 2);
        $this->assertDatabaseCount('statement_import_rows', 3);
        $this->assertDatabaseCount('payslips', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertSame('0.00', $account->refresh()->balance);
    }
}
