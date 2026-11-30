<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use App\Services\Reconciliation\FxEvidenceRegistry;
use App\Services\Reconciliation\ObservationRegistry;
use App\Services\Reconciliation\ObservationSelectionPolicyRegistry;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class ValuationEvidenceReceiptTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_receipt_retains_original_exact_position_after_same_instant_corrections(): void
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic receipt asset', 'type' => 'LIQUIDITY', 'balance' => '0.00']);
        $this->travelTo(new DateTimeImmutable('2052-02-02T10:00:00Z'));
        $policies = new ObservationSelectionPolicyRegistry();
        $qty = $policies->record($owner, 'quantity', 3, 1, 5, true, 0, 'Synthetic policy')['id'];
        $quote = $policies->record($owner, 'quote', 3, 1, 5, true, 0, 'Synthetic policy')['id'];
        $registry = new ObservationRegistry();
        $source = (string) Str::uuid();
        $registry->record($owner, $asset->id, (string) Str::uuid(), 'quantity', 'manual', null, '2052-02-01', '3', 0, 'Synthetic quantity');
        $price = $registry->record($owner, $asset->id, $source, 'quote', 'manual', 'CAD', '2052-02-01', '2.125', 0, 'Synthetic quote');
        $fxSource = (string) Str::uuid();
        $fx = new FxEvidenceRegistry();
        $rate = $fx->record($owner, $fxSource, 'CAD', 'JPY', '2052-02-01', '2', 0, 'Synthetic rate');
        $input = ['asset_id' => $asset->id, 'basis' => 'position', 'source_currency' => 'CAD', 'report_currency' => 'JPY',
            'currency_scale' => 2, 'effective_cutoff' => '2052-02-02', 'knowledge_cutoff' => '2052-02-02T10:00:00+00:00',
            'quantity_policy_id' => $qty, 'quote_policy_id' => $quote, 'fx_revision_id' => $rate['revision_id'], 'fx_max_age_days' => 0,
            'command_id' => (string) Str::uuid()];
        Sanctum::actingAs($owner, ['*']);
        $base = '/api/v1/documents/reconciliation';
        $this->postJson($base.'/valuation-preview', $input)->assertOk()->assertJsonPath('data.estimate_amount', '12.75')
            ->assertJsonMissingPath('data.capture_evidence');
        $this->assertDatabaseCount('valuation_evidence_receipts', 0);
        $response = $this->postJson($base.'/valuation-receipts', $input)->assertOk()
            ->assertJsonPath('data.replayed', false)->assertJsonPath('data.result.estimate_amount', '12.75')
            ->assertJsonPath('data.result.freshness', 'stale')->assertJsonPath('data.inputs.quote.selected.revision_id', $price['revision_id'])
            ->assertJsonPath('data.inputs.quote.selected.value', '2.125')->assertJsonPath('data.inputs.quantity.selected.value', '3')
            ->assertJsonPath('data.result.fx.rate', '2')->assertJsonPath('data.inputs.quote.policy.max_age_days', 5)
            ->assertJsonPath('data.qualified', false)->assertJsonPath('data.posting_authority', false);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $id = $response->json('data.id');
        $path = $base.'/valuation-receipts/'.$id;
        $original = $this->getJson($path)->assertOk()->json('data');
        $registry->record($owner, $asset->id, $source, 'quote', 'manual', 'CAD', '2052-02-01', '4', 1, 'Synthetic correction');
        $fx->record($owner, $fxSource, 'CAD', 'JPY', '2052-02-01', null, 1, 'Synthetic withdrawal', true);
        $this->postJson($base.'/valuation-preview', $input)->assertOk()->assertJsonPath('data.estimate_amount', null);
        $this->assertSame($original, $this->getJson($path)->assertOk()->json('data'));
        $this->assertSame($original + ['replayed' => true], $this->postJson($base.'/valuation-receipts', array_replace($input,
            ['knowledge_cutoff' => '2052-02-02T11:00:00+01:00']))->assertOk()->json('data'));
        $this->postJson($base.'/valuation-receipts', array_replace($input, ['currency_scale' => 3]))->assertUnprocessable();
        $unknown = $this->postJson($base.'/valuation-receipts', array_replace($input, ['command_id' => (string) Str::uuid()]))
            ->assertOk()->assertJsonPath('data.result.status', 'unknown')->assertJsonPath('data.result.estimate_amount', null)
            ->assertJsonPath('data.result.missing', ['fx']);
        $this->assertNotSame($id, $unknown->json('data.id'));
        $this->assertDatabaseCount('valuation_evidence_receipts', 2);
        foreach ([
            fn () => DB::table('valuation_evidence_receipts')->where('id', $id)->update(['encrypted_evidence' => 'Synthetic rewrite']),
            fn () => DB::table('valuation_evidence_receipts')->where('id', $id)->delete(),
        ] as $write) {
            try {
                DB::transaction($write);
                $this->fail('Immutable receipt mutation accepted.');
            } catch (\Illuminate\Database\QueryException $e) {
                $this->assertSame('23514', $e->errorInfo[0]);
            }
        }
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson($path)->assertNotFound();
        $this->postJson($base.'/valuation-receipts', $input)->assertUnprocessable();
        Sanctum::actingAs($owner, ['issue:2fa']);
        $this->getJson($path)->assertForbidden();
        $this->postJson($base.'/valuation-receipts', $input)->assertForbidden();
        $this->assertSame('0.00', $asset->refresh()->balance);
        $this->assertDatabaseCount('transactions', 0);
        $owner->delete();
        $this->assertDatabaseCount('valuation_evidence_receipts', 0);
        $this->travelBack();
    }
}
