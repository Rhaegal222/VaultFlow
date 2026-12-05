<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Reconciliation\SalaryObligationRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class SalaryObligationRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_late_expectation_preserves_unknowns_and_immutable_revisions(): void
    {
        $owner = User::factory()->create();
        $employment = (string) Str::uuid();
        $employer = (string) Str::uuid();
        $service = new SalaryObligationRegistry();
        $service->declareEmployment($owner, $employment, $employer);
        $service->declareEmployment($owner, $employment, $employer);
        $first = $service->record($owner, $employment, '2024-02', 'regular', null, null, '2024-02-01', 0, 'Synthetic initial expectation');
        $this->assertFalse($first['replayed']);
        $this->assertTrue($service->record($owner, $employment, '2024-02', 'regular', null, null, '2024-02-01', 0, 'Synthetic initial expectation')['replayed']);
        $second = $service->record($owner, $employment, '2024-02', 'regular', 73400, '2024-03-15', '2024-02-01', 1, 'Synthetic amended declaration');
        $this->assertSame($first['obligation_id'], $second['obligation_id']);
        $this->assertSame(2, $second['version']);
        $this->assertDatabaseHas('salary_obligation_revisions', ['id' => $first['revision_id'], 'expected_net_minor' => null, 'due_date' => null]);
        $this->assertDatabaseHas('salary_obligation_revisions', ['id' => $second['revision_id'], 'expected_net_minor' => 73400, 'due_date' => '2024-03-15']);
        $this->assertDatabaseCount('salary_employments', 1);
        $this->assertDatabaseCount('salary_obligations', 1);
        $this->assertDatabaseCount('salary_obligation_revisions', 2);
        $this->assertDatabaseCount('payslips', 0);
        $this->assertDatabaseCount('transactions', 0);
        $this->assertStringNotContainsString('Synthetic amended declaration', DB::table('salary_obligation_revisions')->where('id', $second['revision_id'])->value('encrypted_reason'));
        $this->expectException(ValidationException::class);
        $service->record($owner, $employment, '2024-02', 'regular', 73500, null, '2024-02-01', 1, 'Conflicting replay');
    }

    public function test_employment_and_payment_kind_are_distinct_and_owner_scoped(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $service = new SalaryObligationRegistry();
        $a = (string) Str::uuid();
        $b = (string) Str::uuid();
        $employer = (string) Str::uuid();
        $service->declareEmployment($owner, $a, $employer);
        $service->declareEmployment($owner, $b, $employer);
        foreach ([[$a, 'regular'], [$a, 'thirteenth'], [$b, 'regular']] as [$employment, $kind]) {
            $service->record($owner, $employment, '2045-12', $kind, 12300, null, '2045-12-01', 0, 'Synthetic expectation');
        }
        $this->assertDatabaseCount('salary_obligations', 3);
        $this->expectException(ValidationException::class);
        $service->record($other, $a, '2045-12', 'regular', 12300, null, '2045-12-01', 0, 'Foreign expectation');
    }
}
