<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use App\Services\Transactions\LegacyTransferReview;
use App\Services\Transactions\LegacyCashFlowPreview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class LegacyCashFlowListTest extends TestCase
{
    use RefreshDatabase;

    private function row(User $owner, array $attributes = []): Transaction
    {
        return Transaction::create(array_replace([
            'user_id' => $owner->id, 'date' => '2045-07-14', 'amount' => '19.37',
            'type' => 'INCOME', 'currency' => 'EUR', 'description' => 'Synthetic list',
        ], $attributes));
    }

    public function test_list_and_preview_share_classification_and_filter_preserves_unknown_money(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $external = $this->row($owner);
        $target = $this->row($owner);
        $foreign = $this->row($other, ['matched_transfer_id' => $target->id]);
        $source = $this->row($owner, ['matched_transfer_id' => $external->id]);
        // Use an independent ordinary row; the original external row is an inbound target now.
        $plain = $this->row($owner);
        $flag = $this->row($owner, ['is_internal_transfer' => true]);
        $held = $this->row($owner, ['is_internal_transfer' => true]);
        $service = new LegacyTransferReview();
        $operation = (string) Str::uuid();
        $service->request($owner, $held->id, $operation, 'Synthetic list hold');
        $service->quarantine($owner, $held->id, $operation);
        $manual = $this->row($owner, ['type' => 'TRANSFER']);
        $unknown = $this->row($owner, ['currency' => null]);
        $large = $this->row($owner, ['amount' => '10000000000.00']);
        $otherType = $this->row($owner, ['type' => 'SET']);
        Sanctum::actingAs($owner, ['*']);
        $response = $this->getJson('/api/v1/transactions?limit=50')->assertOk()->assertJsonPath('data.total', 10);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $rows = collect($response->json('data.data'))->keyBy('id');
        $this->assertFalse($rows->has($foreign->id));
        foreach ([$external, $target, $source, $held, $manual] as $row) {
            $this->assertSame('unresolved_transfer', $rows[$row->id]['legacy_cash_flow_state']);
        }
        $this->assertSame('legacy_transfer_flag', $rows[$flag->id]['legacy_cash_flow_state']);
        $this->assertSame('external_candidate', $rows[$plain->id]['legacy_cash_flow_state']);
        $this->assertSame('unqualified_money', $rows[$unknown->id]['legacy_cash_flow_state']);
        $this->assertSame('unqualified_money', $rows[$large->id]['legacy_cash_flow_state']);
        $this->assertSame('other', $rows[$otherType->id]['legacy_cash_flow_state']);
        $preview = (new LegacyCashFlowPreview())->preview($owner, '2045-07-01', '2045-07-31');
        foreach ($preview['counts'] as $state => $count) {
            $this->assertSame($count, $rows->where('legacy_cash_flow_state', $state)->count());
        }
        $filtered = $this->getJson('/api/v1/transactions?exclude_transfers=1&limit=2')->assertOk()
            ->assertJsonPath('data.total', 4);
        $second = $this->getJson('/api/v1/transactions?exclude_transfers=1&limit=2&page=2')->assertOk();
        $ids = array_merge(array_column($filtered->json('data.data'), 'id'), array_column($second->json('data.data'), 'id'));
        $this->assertEqualsCanonicalizing([$plain->id, $unknown->id, $large->id, $otherType->id], $ids);
        $this->getJson('/api/v1/transactions?exclude_transfers=1&type=INCOME')->assertOk()->assertJsonPath('data.total', 3);
        $this->assertTrue($held->refresh()->is_internal_transfer);
        $this->assertDatabaseCount('transactions', 11);
        Sanctum::actingAs($owner, ['issue:2fa']);
        $this->getJson('/api/v1/transactions')->assertForbidden();
    }

    public function test_detail_and_mutation_responses_use_current_state_and_private_headers(): void
    {
        $owner = User::factory()->create();
        $row = $this->row($owner);
        Sanctum::actingAs($owner, ['*']);
        $path = '/api/v1/transactions/'.$row->id;
        $first = $this->getJson($path)->assertOk()->assertJsonPath('data.legacy_cash_flow_state', 'external_candidate');
        $this->assertStringContainsString('no-store', $first->headers->get('Cache-Control'));
        $this->row($owner, ['matched_transfer_id' => $row->id]);
        $this->getJson($path)->assertOk()->assertJsonPath('data.legacy_cash_flow_state', 'unresolved_transfer');
        $created = $this->postJson('/api/v1/transactions', [
            'date' => '2045-07-14', 'amount' => 12, 'type' => 'INCOME',
            'description' => 'Synthetic new movement', 'currency' => 'EUR',
        ])->assertCreated()->assertJsonPath('data.legacy_cash_flow_state', 'external_candidate');
        $this->assertStringContainsString('no-store', $created->headers->get('Cache-Control'));
        foreach (['0', '-1', 'abc', '1001'] as $limit) {
            $invalid = $this->getJson('/api/v1/transactions?limit='.$limit)->assertUnprocessable();
            $this->assertStringContainsString('no-store', $invalid->headers->get('Cache-Control'));
        }
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $foreign = $this->getJson($path)->assertForbidden();
        $this->assertStringContainsString('no-store', $foreign->headers->get('Cache-Control'));
    }
}
