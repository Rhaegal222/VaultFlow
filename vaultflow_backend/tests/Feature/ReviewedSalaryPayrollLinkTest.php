<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Reconciliation\ReviewedSalaryPayrollLink;
use App\Services\Reconciliation\SalaryObligationRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ReviewedSalaryPayrollLinkTest extends TestCase
{
    use RefreshDatabase;

    private function obligation(User $owner, string $month): string
    {
        $service = new SalaryObligationRegistry();
        $employment = (string) Str::uuid();
        $service->declareEmployment($owner, $employment, (string) Str::uuid());
        return $service->record($owner, $employment, $month, 'regular', 8300, null, $month.'-01', 0, 'Synthetic expectation')['obligation_id'];
    }

    private function document(User $owner, string $kind = 'ordinaria', string $employer = 'Synthetic Employer', string $net = '81,00'): string
    {
        Sanctum::actingAs($owner, ['*']);
        $text = "Busta paga\nCompetenza: 02/2023\nDatore di lavoro: $employer\nTipo retribuzione: $kind\nRetribuzione lorda: 107,00\nNetto a pagare: $net";
        $id = $this->postJson('/api/v1/payslips', ['text' => $text])->assertStatus(202)->json('data.id');
        $this->postJson('/api/v1/documents/'.$id.'/process')->assertOk();
        $this->postJson('/api/v1/documents/'.$id.'/review', ['revision' => 1, 'decision' => 'confirm'])->assertOk();
        return $id;
    }

    public function test_late_reviewed_payroll_link_is_separate_from_expected_net_and_receipt(): void
    {
        $owner = User::factory()->create();
        $obligation = $this->obligation($owner, '2023-02');
        $document = $this->document($owner);
        $service = new ReviewedSalaryPayrollLink();
        $this->assertNull($service->current($owner, $obligation));
        $link = $service->link($owner, $obligation, $document, 1, 0, 'EUR', 'Synthetic explicit employment association');
        $this->assertFalse($link['replayed']);
        $this->assertTrue($service->link($owner, $obligation, $document, 1, 0, 'EUR', 'Synthetic explicit employment association')['replayed']);
        $this->assertSame(8100, $service->current($owner, $obligation)['net_minor']);
        $this->assertSame('owner_declared', $service->current($owner, $obligation)['identity_basis']);
        $this->assertDatabaseHas('salary_obligation_revisions', ['salary_obligation_id' => $obligation, 'expected_net_minor' => 8300]);
        $this->assertDatabaseCount('payslips', 0);
        $this->assertDatabaseCount('transactions', 0);
        DB::table('financial_documents')->where('id', $document)->update(['status' => 'pending']);
        $this->assertNull($service->current($owner, $obligation));
        $this->assertDatabaseCount('salary_payroll_links', 1);
    }

    public function test_wrong_competence_and_cross_owner_association_are_rejected(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $wrong = $this->obligation($owner, '2023-03');
        $foreign = $this->obligation($other, '2023-02');
        $document = $this->document($owner);
        $service = new ReviewedSalaryPayrollLink();
        foreach ([$wrong, $foreign] as $id) {
            try {
                $service->link($owner, $id, $document, 1, 0, 'EUR', 'Synthetic incorrect link');
                $this->fail('Invalid association accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('salary_payroll_links', 0);
            }
        }
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_reviewed_payroll_isolated_by_employment_payment_kind_and_document_identity(): void
    {
        $owner = User::factory()->create();
        $registry = new SalaryObligationRegistry();
        $a = (string) Str::uuid();
        $b = (string) Str::uuid();
        $employer = (string) Str::uuid();
        $registry->declareEmployment($owner, $a, $employer);
        $registry->declareEmployment($owner, $b, $employer);
        $ids = [];
        foreach ([['a', $a, 'regular'], ['extra', $a, 'thirteenth'], ['b', $b, 'regular'], ['fourteenth', $a, 'fourteenth']] as [$key, $employment, $kind]) {
            $ids[$key] = $registry->record($owner, $employment, '2023-02', $kind, 9100, null, '2023-02-01', 0, 'Synthetic independent expectation')['obligation_id'];
        }
        $this->assertCount(4, array_unique($ids));
        $regular = $this->document($owner);
        $extra = $this->document($owner, kind: 'tredicesima');
        $other = $this->document($owner, employer: 'Synthetic Employer B', net: '79,00');
        $this->assertCount(3, array_unique([$regular, $extra, $other]));
        $service = new ReviewedSalaryPayrollLink();
        $first = $service->link($owner, $ids['a'], $regular, 1, 0, 'EUR', 'Synthetic reviewed link A');
        foreach ([[$ids['b'], $regular], [$ids['extra'], $regular], [$ids['a'], $extra], [$ids['fourteenth'], $extra]] as [$id, $document]) {
            try {
                $service->link($owner, $id, $document, 1, 0, 'EUR', 'Synthetic invalid link');
                $this->fail('Invalid or already assigned payroll accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('salary_payroll_links', 1);
            }
        }
        $this->assertSame($first['id'], $service->current($owner, $ids['a'])['id']);
        $this->assertNull($service->current($owner, $ids['b']));
        $this->assertNull($service->current($owner, $ids['extra']));
        $extraLink = $service->link($owner, $ids['extra'], $extra, 1, 0, 'EUR', 'Synthetic reviewed extra');
        $otherLink = $service->link($owner, $ids['b'], $other, 1, 0, 'EUR', 'Synthetic reviewed link B');
        $this->assertCount(3, array_unique([$first['id'], $extraLink['id'], $otherLink['id']]));
        $projection = new \\App\\Services\\Reconciliation\\CurrentSalaryReconciliation();
        foreach ([['a', $first['id'], 8100], ['extra', $extraLink['id'], 8100], ['b', $otherLink['id'], 7900]] as [$key, $link, $net]) {
            $row = $projection->forObligation($owner, $ids[$key]);
            $this->assertSame($ids[$key], $row['obligation_id']);
            $this->assertSame($link, $row['payroll_link_id']);
            $this->assertSame($net, $row['confirmed_payroll_net_minor']);
            $this->assertSame($net, $row['residual_minor']);
            $this->assertSame('unmatched', $row['matching_status']);
            $this->assertSame('unknown', $row['coverage_status']);
            $this->assertFalse($row['overdue']);
        }
        $missing = $projection->forObligation($owner, $ids['fourteenth']);
        $this->assertFalse($missing['payroll_available']);
        $this->assertNull($missing['confirmed_payroll_net_minor']);
        $this->assertNull($missing['residual_minor']);
        $this->assertDatabaseCount('salary_payroll_links', 3);
        $this->assertDatabaseCount('salary_receipt_active', 0);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_confirmed_zero_payroll_is_distinct_from_missing_document_without_inventing_receipts(): void
    {
        $owner = User::factory()->create();
        $zero = $this->obligation($owner, '2023-02');
        $missing = $this->obligation($owner, '2023-02');
        $document = $this->document($owner, net: '0,00');
        $service = new ReviewedSalaryPayrollLink();
        $link = $service->link($owner, $zero, $document, 1, 0, 'EUR', 'Synthetic confirmed zero');
        $this->assertSame(0, $service->current($owner, $zero)['net_minor']);
        $this->assertNull($service->current($owner, $missing));
        $projection = new \\App\\Services\\Reconciliation\\CurrentSalaryReconciliation();
        $known = $projection->forObligation($owner, $zero);
        $unknown = $projection->forObligation($owner, $missing);
        $this->assertTrue($known['payroll_available']);
        $this->assertSame($link['id'], $known['payroll_link_id']);
        $this->assertSame(0, $known['confirmed_payroll_net_minor']);
        $this->assertSame(0, $known['allocated_minor']);
        $this->assertSame(0, $known['residual_minor']);
        $this->assertSame(-8300, $known['payroll_expected_difference_minor']);
        $this->assertSame([], $known['allocations']);
        $this->assertFalse($unknown['payroll_available']);
        $this->assertNull($unknown['confirmed_payroll_net_minor']);
        $this->assertNull($unknown['residual_minor']);
        $this->assertNull($unknown['payroll_expected_difference_minor']);
        foreach ([$known, $unknown] as $row) {
            $this->assertSame('unknown', $row['coverage_status']);
            $this->assertFalse($row['overdue']);
        }
        // Characterize current persisted behavior, not an approved status policy.
        // Pure CON-08 proposal returns matched for a zero target; this read model
        // requires a positive allocated amount. Joint contract review is pending.
        $this->assertSame('unmatched', $known['matching_status']);
        $this->assertSame('unmatched', $unknown['matching_status']);
        $this->assertDatabaseCount('salary_receipt_active', 0);
        $this->assertDatabaseCount('transactions', 0);
    }
}
