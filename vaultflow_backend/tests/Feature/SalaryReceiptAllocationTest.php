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
use App\Services\Reconciliation\SalaryReceiptAllocation;
use App\Services\Reconciliation\StagedTransferReconciliation;
use App\Services\Reconciliation\StatementImportApplication;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class SalaryReceiptAllocationTest extends TestCase
{
    use RefreshDatabase;

    private function payroll(User $owner, ?string $dueDate = null, ?int $expectedNet = 8700): array
    {
        $registry = new SalaryObligationRegistry();
        $employment = (string) Str::uuid();
        $registry->declareEmployment($owner, $employment, (string) Str::uuid());
        $obligation = $registry->record($owner, $employment, '2022-01', 'regular', $expectedNet, $dueDate, '2022-01-01', 0, 'Synthetic declaration');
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

    public function test_late_partial_receipts_replay_capacity_and_reversal(): void
    {
        $owner = User::factory()->create();
        [$obligation, $revision, $payroll] = $this->payroll($owner);
        $a = $this->stage($owner, '31,00', true, 'Synthetic credit A');
        $b = $this->stage($owner, '54,00', true, 'Synthetic credit B');
        $c = $this->stage($owner, '1,00', true, 'Synthetic excess');
        $service = new SalaryReceiptAllocation();
        $operation = (string) Str::uuid();
        $first = $service->allocate($owner, $obligation, $revision, $payroll, $operation, [$a], 'Synthetic reviewed partial');
        $this->assertSame(3100, $first['allocated_minor']);
        $projection = new \App\Services\Reconciliation\CurrentSalaryReconciliation();
        $partial = $projection->forObligation($owner, $obligation);
        $this->assertSame('partial', $partial['matching_status']);
        $this->assertSame(3100, $partial['allocated_minor']);
        $this->assertSame(5400, $partial['residual_minor']);
        $this->assertSame(-200, $partial['payroll_expected_difference_minor']);
        $this->assertSame('unknown', $partial['coverage_status']);
        $this->assertFalse($partial['overdue']);
        $this->assertTrue($service->allocate($owner, $obligation, $revision, $payroll, $operation, [$a], 'Synthetic reviewed partial')['replayed']);
        $second = $service->allocate($owner, $obligation, $revision, $payroll, (string) Str::uuid(), [$b], 'Synthetic reviewed remainder');
        $this->assertSame(5400, $second['allocated_minor']);
        $this->assertSame('matched', $projection->forObligation($owner, $obligation)['matching_status']);
        $this->assertSame(0, $projection->forObligation($owner, $obligation)['residual_minor']);
        foreach ([$a, $c] as $invalid) {
            try {
                $service->allocate($owner, $obligation, $revision, $payroll, (string) Str::uuid(), [$invalid], 'Synthetic invalid allocation');
                $this->fail('Invalid allocation succeeded.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('salary_receipt_active', 2);
            }
        }
        $reversal = $service->reverse($owner, $first['id'], 'Synthetic correction');
        $this->assertFalse($reversal['replayed']);
        $this->assertTrue($service->reverse($owner, $first['id'], 'Synthetic correction')['replayed']);
        $this->assertDatabaseCount('salary_receipt_active', 1);
        $this->assertSame(5400, $projection->forObligation($owner, $obligation)['allocated_minor']);
        $this->assertSame(3100, $projection->forObligation($owner, $obligation)['residual_minor']);
        $document = DB::table('statement_import_rows as r')->join('statement_imports as i', 'i.id', '=', 'r.statement_import_id')
            ->where('r.id', $b)->value('i.financial_document_id');
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        $stale = $projection->forObligation($owner, $obligation);
        $this->assertSame('requires_review', $stale['matching_status']);
        $this->assertNull($stale['allocated_minor']);
        $this->assertNull($stale['residual_minor']);
        $this->assertDatabaseCount('salary_receipt_allocations', 2);
        $this->assertDatabaseCount('salary_receipt_reversals', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_due_day_and_reviewed_receipts_do_not_establish_payment_absence_or_coverage(): void
    {
        $owner = User::factory()->create();
        $projection = new \App\Services\Reconciliation\CurrentSalaryReconciliation();
        $this->travelTo(\Carbon\CarbonImmutable::parse('2022-06-11T12:00:00Z'));
        try {
            [$obligation, $revision, $payroll] = $this->payroll($owner, '2022-06-12');
            $first = $this->stage($owner, '31,00', true, 'Synthetic due boundary A');
            $second = $this->stage($owner, '54,00', true, 'Synthetic due boundary B');
            // A confirmed payslip and available unallocated bank movements
            // are not evidence of payment absence or a complete account scope.
            foreach (['2022-06-11' => 'not_due', '2022-06-12' => 'not_due', '2022-06-13' => 'past_due'] as $day => $dueStatus) {
                $this->travelTo(\Carbon\CarbonImmutable::parse($day.'T12:00:00Z'));
                $state = $projection->forObligation($owner, $obligation);
                $this->assertSame('2022-06-12', $state['due_date']);
                $this->assertSame($dueStatus, $state['due_status']);
                $this->assertSame('unmatched', $state['matching_status']);
                $this->assertSame(0, $state['allocated_minor']);
                $this->assertSame(8500, $state['residual_minor']);
                $this->assertSame('unknown', $state['coverage_status']);
                $this->assertFalse($state['overdue']);
            }
            $service = new SalaryReceiptAllocation();
            $receipt = $service->allocate($owner, $obligation, $revision, $payroll, (string) Str::uuid(), [$first], 'Synthetic first reviewed receipt');
            $partial = $projection->forObligation($owner, $obligation);
            $this->assertSame('partial', $partial['matching_status']);
            $this->assertSame(3100, $partial['allocated_minor']);
            $this->assertSame(5400, $partial['residual_minor']);
            $this->assertSame('past_due', $partial['due_status']);
            $this->assertSame('unknown', $partial['coverage_status']);
            $this->assertFalse($partial['overdue']);
            $service->allocate($owner, $obligation, $revision, $payroll, (string) Str::uuid(), [$second], 'Synthetic second reviewed receipt');
            $matched = $projection->forObligation($owner, $obligation);
            $this->assertSame('matched', $matched['matching_status']);
            $this->assertSame(8500, $matched['allocated_minor']);
            $this->assertSame(0, $matched['residual_minor']);
            $this->assertSame('past_due', $matched['due_status']);
            $this->assertSame('unknown', $matched['coverage_status']);
            $this->assertFalse($matched['overdue']);
            $service->reverse($owner, $receipt['id'], 'Synthetic due boundary reversal');
            $reversed = $projection->forObligation($owner, $obligation);
            $this->assertSame('partial', $reversed['matching_status']);
            $this->assertSame(3100, $reversed['residual_minor']);
            $this->assertSame('past_due', $reversed['due_status']);
            $this->assertSame('unknown', $reversed['coverage_status']);
            $this->assertFalse($reversed['overdue']);
            $this->assertDatabaseCount('salary_receipt_allocations', 2);
            $this->assertDatabaseCount('salary_receipt_active', 1);
            $this->assertDatabaseCount('transactions', 0);
            $this->assertDatabaseCount('ledger_postings', 0);
        } finally {
            $this->travelBack();
        }
    }

    public function test_unknown_and_declared_zero_expectation_keep_confirmed_payroll_and_receipts_independent(): void
    {
        $projection = new \App\Services\Reconciliation\CurrentSalaryReconciliation();
        foreach ([null, 0] as $expected) {
            $owner = User::factory()->create();
            [$obligation, $revision, $payroll] = $this->payroll($owner, null, $expected);
            $state = $projection->forObligation($owner, $obligation);
            $this->assertSame($expected, $state['expected_net_minor']);
            $this->assertSame(8500, $state['confirmed_payroll_net_minor']);
            $this->assertSame($expected === null ? null : 8500, $state['payroll_expected_difference_minor']);
            $this->assertSame('unmatched', $state['matching_status']);
            $this->assertSame(0, $state['allocated_minor']);
            $this->assertSame(8500, $state['residual_minor']);
            $this->assertSame('unknown', $state['due_status']);
            $this->assertSame('unknown', $state['coverage_status']);
            $this->assertFalse($state['overdue']);
            $movement = $this->stage($owner, '85,00', true, 'Synthetic independently reviewed full receipt');
            (new SalaryReceiptAllocation())->allocate($owner, $obligation, $revision, $payroll,
                (string) Str::uuid(), [$movement], 'Synthetic reviewed payment');
            $matched = $projection->forObligation($owner, $obligation);
            $this->assertSame($expected, $matched['expected_net_minor']);
            $this->assertSame(8500, $matched['confirmed_payroll_net_minor']);
            $this->assertSame($expected === null ? null : 8500, $matched['payroll_expected_difference_minor']);
            $this->assertSame('matched', $matched['matching_status']);
            $this->assertSame(8500, $matched['allocated_minor']);
            $this->assertSame(0, $matched['residual_minor']);
            $this->assertSame('unknown', $matched['due_status']);
            $this->assertSame('unknown', $matched['coverage_status']);
            $this->assertFalse($matched['overdue']);
            $this->assertDatabaseHas('salary_obligation_revisions', ['id' => $revision, 'expected_net_minor' => $expected]);
            $response = $this->getJson('/api/v1/documents/reconciliation/salary/'.$obligation)->assertOk()
                ->assertJsonPath('data.expected_net_minor', $expected)
                ->assertJsonPath('data.payroll_expected_difference_minor', $expected === null ? null : 8500)
                ->assertJsonPath('data.matching_status', 'matched')
                ->assertJsonPath('data.residual_minor', 0)
                ->assertJsonPath('data.coverage_status', 'unknown');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
        $this->assertDatabaseCount('salary_receipt_allocations', 2);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('ledger_postings', 0);
    }

    public function test_transfer_and_salary_roles_are_mutually_exclusive(): void
    {
        $owner = User::factory()->create();
        [$obligation, $revision, $payroll] = $this->payroll($owner);
        $in = $this->stage($owner, '31,00', true, 'Synthetic credit');
        $out = $this->stage($owner, '31,00', false, 'Synthetic debit');
        $service = new SalaryReceiptAllocation();
        $transfer = new StagedTransferReconciliation();
        $pair = $transfer->confirmExact($owner, $out, $in);
        try {
            $service->allocate($owner, $obligation, $revision, $payroll, (string) Str::uuid(), [$in], 'Synthetic conflicting role');
            $this->fail('Transfer reused as salary.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('salary_receipt_active', 0);
        }
        $transfer->reverse($owner, $pair['id'], 'Synthetic reversal');
        $receipt = $service->allocate($owner, $obligation, $revision, $payroll, (string) Str::uuid(), [$in], 'Synthetic reviewed salary');
        $this->assertFalse($receipt['replayed']);
        try {
            $service->reverse(User::factory()->create(), $receipt['id'], 'Foreign reversal');
            $this->fail('Foreign reversal succeeded.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('salary_receipt_active', 1);
        }
        $this->expectException(ValidationException::class);
        $transfer->confirmExact($owner, $out, $in);
    }

    public function test_private_salary_commands_preserve_unknowns_and_require_reviewed_receipts(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation/salary';
        $employment = (string) Str::uuid();
        $employer = (string) Str::uuid();
        $this->postJson($base.'/employments', ['employment_id' => $employment, 'employer_id' => $employer])->assertOk();
        $input = ['employment_id' => $employment, 'competence_month' => '2022-01', 'payment_kind' => 'regular',
            'expected_net_minor' => null, 'due_date' => null, 'effective_on' => '2022-01-01',
            'expected_version' => 0, 'reason' => 'Synthetic unknown expectation'];
        $obligation = $this->postJson($base.'/obligations', $input)->assertOk();
        $id = $obligation->json('data.obligation_id');
        $revision = $obligation->json('data.revision_id');
        $this->getJson($base.'/'.$id)->assertOk()->assertJsonPath('data.expected_net_minor', null)
            ->assertJsonPath('data.confirmed_payroll_net_minor', null);
        $text = "Busta paga\nCompetenza: 01/2022\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 113,00\nNetto a pagare: 85,00";
        $doc = $this->postJson('/api/v1/payslips', ['text' => $text])->assertStatus(202)->json('data.id');
        $this->postJson('/api/v1/documents/'.$doc.'/process')->assertOk();
        $this->postJson('/api/v1/documents/'.$doc.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        $link = $this->postJson($base.'/'.$id.'/link-payroll', [
            'document_id' => $doc, 'revision' => 1, 'expected_version' => 0, 'declared_currency' => 'EUR',
            'reason' => 'Synthetic reviewed link',
        ])->assertOk()->json('data.id');
        $credit = $this->stage($owner, '31,00', true, 'Synthetic receipt');
        $allocation = ['revision_id' => $revision, 'payroll_link_id' => $link, 'operation_id' => (string) Str::uuid(),
            'movement_ids' => [$credit], 'reason' => 'Synthetic reviewed allocation'];
        $first = $this->postJson($base.'/'.$id.'/allocate', $allocation)->assertOk()->assertJsonPath('data.allocated_minor', 3100);
        $this->assertStringContainsString('no-store', $first->headers->get('Cache-Control'));
        $this->postJson($base.'/'.$id.'/allocate', $allocation)->assertOk()->assertJsonPath('data.replayed', true);
        $this->getJson($base.'/'.$id)->assertOk()->assertJsonPath('data.matching_status', 'partial')
            ->assertJsonPath('data.residual_minor', 5400);
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $foreign = $this->getJson($base.'/'.$id)->assertUnprocessable();
        $this->assertStringContainsString('no-store', $foreign->headers->get('Cache-Control'));
        $this->postJson($base.'/'.$id.'/allocate', $allocation)->assertUnprocessable();
        Sanctum::actingAs($owner, ['issue:2fa']);
        $this->postJson($base.'/'.$id.'/allocate', $allocation)->assertForbidden();
        Sanctum::actingAs($owner, ['*']);
        $this->postJson($base.'/allocations/'.$first->json('data.id').'/reverse', ['reason' => 'Synthetic correction'])->assertOk();
        $this->getJson($base.'/'.$id)->assertOk()->assertJsonPath('data.allocated_minor', 0)
            ->assertJsonPath('data.residual_minor', 8500);
        $this->assertDatabaseCount('salary_receipt_allocations', 1);
        $this->assertDatabaseCount('transactions', 0);
    }


    public function test_database_rejects_foreign_amount_and_conflicting_active_role(): void
    {
        $owner = User::factory()->create();
        [$obligation, $revision, $payroll] = $this->payroll($owner);
        $in = $this->stage($owner, '19,00', true, 'Synthetic credit');
        $out = $this->stage($owner, '19,00', false, 'Synthetic debit');
        $foreign = $this->stage(User::factory()->create(), '19,00', true, 'Synthetic foreign credit');
        $pair = (new StagedTransferReconciliation())->confirmExact($owner, $out, $in);
        $decision = (string) Str::uuid();
        DB::table('salary_receipt_decisions')->insert([
            'id' => $decision, 'user_id' => $owner->id, 'obligation_id' => $obligation,
            'obligation_revision_id' => $revision, 'payroll_link_id' => $payroll,
            'operation_id' => (string) Str::uuid(), 'payload_digest' => str_repeat('a', 64),
            'encrypted_reason' => \Illuminate\Support\Facades\Crypt::encryptString('Synthetic direct test'),
            'decided_at' => now(),
        ]);
        foreach ([[$foreign, 1900], [$out, 1900], [$in, 1899]] as [$id, $amount]) {
            $this->rejectSql(fn () => DB::table('salary_receipt_allocations')->insert([
                'decision_id' => $decision, 'movement_id' => $id, 'amount_minor' => $amount,
            ]), '23514');
        }
        DB::table('salary_receipt_allocations')->insert(['decision_id' => $decision, 'movement_id' => $in, 'amount_minor' => 1900]);
        $this->rejectSql(fn () => DB::table('salary_receipt_active')->insert([
            'movement_id' => $in, 'decision_id' => $decision,
        ]), '23505');
        $this->assertDatabaseCount('salary_receipt_active', 0);
        (new StagedTransferReconciliation())->reverse($owner, $pair['id'], 'Synthetic correction');
        DB::table('salary_receipt_active')->insert(['movement_id' => $in, 'decision_id' => $decision]);
        $this->assertDatabaseHas('p2_active_movement_reservations', ['movement_id' => $in, 'role' => 'salary']);
        (new SalaryReceiptAllocation())->reverse($owner, $decision, 'Synthetic correction');
        $this->assertDatabaseCount('p2_active_movement_reservations', 0);
    }

    private function rejectSql(callable $write, string $state): void
    {
        try {
            DB::transaction($write);
            $this->fail('Invalid direct write accepted.');
        } catch (\Illuminate\Database\QueryException $e) {
            $this->assertSame($state, $e->errorInfo[0]);
        }
    }

}
