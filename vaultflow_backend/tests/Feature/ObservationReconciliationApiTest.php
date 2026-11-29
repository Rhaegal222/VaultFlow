<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ObservationReconciliationApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_declared_observations_selection_review_and_fx_preview(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic API evidence', 'type' => 'LIQUIDITY', 'balance' => '7.00']);
        Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation';
        $policy = $this->postJson($base.'/observation-policies', [
            'metric' => 'cash_balance', 'manual_rank' => 3, 'estimate_rank' => 3, 'max_age_days' => 5,
            'fresh_first' => true, 'expected_version' => 0, 'reason' => 'Synthetic policy',
        ])->assertOk()->json('data.id');
        $input = ['asset_id' => $asset->id, 'source_id' => (string) Str::uuid(), 'metric' => 'cash_balance',
            'provenance' => 'manual', 'currency' => 'USD', 'effective_on' => '2022-01-01',
            'value' => '1.005', 'expected_version' => 0, 'reason' => 'Synthetic observation'];
        $this->postJson($base.'/observations', array_replace($input, ['value' => 1.005]))->assertUnprocessable();
        $this->postJson($base.'/observations', $input + ['verified_at' => '2022-01-01'])->assertUnprocessable();
        $first = $this->postJson($base.'/observations', $input)->assertOk()->json('data.revision_id');
        $second = $this->postJson($base.'/observations', array_replace($input, ['source_id' => (string) Str::uuid(), 'value' => '3']))
            ->assertOk()->json('data.revision_id');
        $scope = ['asset_id' => $asset->id, 'metric' => 'cash_balance', 'currency' => 'USD', 'policy_id' => $policy];
        $this->postJson($base.'/observations/pin', $scope + ['revision_id' => $first, 'valid_from' => '2022-01-01',
            'valid_through' => '2022-01-10', 'expected_version' => 0, 'reason' => 'Synthetic pin'])->assertOk();
        $this->postJson($base.'/observations/acknowledge', $scope + ['revision_a' => $first, 'revision_b' => $second,
            'effective_cutoff' => '2022-01-02', 'reason' => 'Synthetic conflict'])->assertOk();
        $cutoff = ['effective_cutoff' => '2022-01-02', 'knowledge_cutoff' => now()->addMinute()->format('Y-m-d\TH:i:sP')];
        $selected = $this->postJson($base.'/observations/select', $scope + $cutoff)->assertOk()
            ->assertJsonPath('data.selected.revision_id', $first)->assertJsonPath('data.qualified', false)
            ->assertJsonPath('data.discrepancies.0.acknowledged', true)->assertJsonPath('data.candidate_count', 2)
            ->assertJsonMissingPath('data.candidates');
        $this->assertStringContainsString('no-store', $selected->headers->get('Cache-Control'));
        // Keep FX write before selection in a different metric scope; it cannot invalidate the cash pin.
        $fx = $this->postJson($base.'/fx', ['source_id' => (string) Str::uuid(), 'base_currency' => 'USD',
            'quote_currency' => 'EUR', 'effective_on' => '2022-01-01', 'rate' => '2', 'expected_version' => 0,
            'reason' => 'Synthetic FX'])->assertOk()->json('data.revision_id');
        $preview = ['asset_id' => $asset->id, 'basis' => 'cash', 'source_currency' => 'USD',
            'report_currency' => 'EUR', 'currency_scale' => 2, 'cash_policy_id' => $policy] + $cutoff;
        $this->postJson($base.'/valuation-preview', $preview)->assertOk()->assertJsonPath('data.estimate_amount', null);
        $result = $this->postJson($base.'/valuation-preview', $preview + ['fx_revision_id' => $fx, 'fx_max_age_days' => 5])
            ->assertOk()->assertJsonPath('data.estimate_amount', '2.01')->assertJsonPath('data.qualified_amount', null)
            ->assertJsonPath('data.qualified', false);
        $this->assertStringContainsString('no-store', $result->headers->get('Cache-Control'));
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $denied = $this->postJson($base.'/observations/select', $scope + $cutoff)->assertUnprocessable();
        $this->assertStringContainsString('no-store', $denied->headers->get('Cache-Control'));
        Sanctum::actingAs($owner, ['issue:2fa']);
        $this->postJson($base.'/valuation-preview', $preview)->assertForbidden();
        $this->assertSame('7.00', $asset->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
    }
}
