<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\Transactions\LegacyCashFlowPreview;
use App\Services\Transactions\LegacyTransferReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class LegacyCashFlowPreviewTest extends TestCase
{
    use RefreshDatabase;

    private function row(User $owner, array $attributes = []): Transaction
    {
        return Transaction::create(array_replace([
            'user_id' => $owner->id, 'date' => '2046-03-12', 'amount' => '13.21',
            'type' => 'INCOME', 'currency' => 'EUR', 'description' => 'Synthetic preview',
        ], $attributes));
    }

    public function test_preview_excludes_unresolved_and_unknown_money_without_certifying_totals(): void
    {
        $owner = User::factory()->create();
        $this->row($owner);
        $this->row($owner, ['type' => 'EXPENSE', 'amount' => '3.02']);
        $target = $this->row($owner);
        $this->row($owner, ['date' => '2046-02-28', 'matched_transfer_id' => $target->id]);
        $hold = $this->row($owner, ['is_internal_transfer' => true]);
        $service = new LegacyTransferReview();
        $key = (string) Str::uuid();
        $service->request($owner, $hold->id, $key, 'Synthetic review');
        $service->quarantine($owner, $hold->id, $key);
        $this->row($owner, ['is_internal_transfer' => true]);
        $this->row($owner, ['currency' => null]);
        $this->row($owner, ['type' => 'TRANSFER']);
        $this->row($owner, ['type' => 'SET']);
        $this->row(User::factory()->create());
        Sanctum::actingAs($owner, ['*']);
        $response = $this->postJson('/api/v1/transactions/legacy-cash-flow-preview', [
            'start' => '2046-03-01', 'end' => '2046-03-31',
        ])->assertOk()->assertJsonPath('data.row_count', 8)
            ->assertJsonPath('data.counts.unresolved_transfer', 3)
            ->assertJsonPath('data.counts.legacy_transfer_flag', 1)
            ->assertJsonPath('data.counts.unqualified_money', 1)
            ->assertJsonPath('data.counts.other', 1)
            ->assertJsonPath('data.counts.external_candidate', 2)
            ->assertJsonPath('data.external_candidate_totals.income_minor', 1321)
            ->assertJsonPath('data.external_candidate_totals.expense_minor', 302)
            ->assertJsonPath('data.external_candidate_totals.net_minor', 1019)
            ->assertJsonPath('data.complete_external_totals', null)
            ->assertJsonPath('data.coverage_known', false)
            ->assertJsonPath('data.posting_authority', false);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertTrue($hold->refresh()->is_internal_transfer);
        $this->assertDatabaseCount('transactions', 10);
    }

    public function test_empty_scope_and_reversed_period_and_limited_token(): void
    {
        $owner = User::factory()->create();
        $service = new LegacyCashFlowPreview();
        $result = $service->preview($owner, '2046-04-01', '2046-04-30');
        $this->assertSame(0, $result['row_count']);
        $this->assertNull($result['complete_external_totals']);
        $path = '/api/v1/transactions/legacy-cash-flow-preview';
        Sanctum::actingAs($owner, ['*']);
        $this->postJson($path, ['start' => '2046-04-30', 'end' => '2046-04-01'])->assertUnprocessable();
        Sanctum::actingAs($owner, ['issue:2fa']);
        $this->postJson($path, ['start' => '2046-04-01', 'end' => '2046-04-30'])->assertForbidden();
    }
}
