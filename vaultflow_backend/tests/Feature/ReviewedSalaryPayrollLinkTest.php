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

    private function document(User $owner): string
    {
        Sanctum::actingAs($owner, ['*']);
        $text = "Busta paga\nCompetenza: 02/2023\nDatore di lavoro: Synthetic Employer\nTipo retribuzione: ordinaria\nRetribuzione lorda: 107,00\nNetto a pagare: 81,00";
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
}
