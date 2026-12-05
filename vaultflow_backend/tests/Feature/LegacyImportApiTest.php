<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class LegacyImportApiTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/api/v1/transactions/import';

    private function payload(User $owner, ?string $key = null): array
    {
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic import account', 'type' => 'LIQUIDITY']);
        $row = ['date' => '2048-05-01', 'amount' => 43, 'currency' => 'EUR', 'type' => 'INCOME',
            'description' => 'Synthetic import', 'to_asset_id' => $asset->id];
        return ['operation_id' => $key ?? (string) Str::uuid(), 'transactions' => [$row, $row]];
    }

    private function assertPrivate(TestResponse $response): void
    {
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
    }

    public function test_keyed_import_replays_order_and_rejects_changed_payload(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $payload = $this->payload($owner);
        $first = $this->postJson(self::PATH, $payload)->assertCreated()->assertJsonPath('data.replayed', false);
        $this->assertPrivate($first);
        $again = $this->postJson(self::PATH, $payload)->assertOk()->assertJsonPath('data.replayed', true);
        $this->assertPrivate($again);
        $ids = array_column($first->json('data.transactions'), 'id');
        $this->assertCount(2, array_unique($ids));
        $this->assertSame($ids, array_column($again->json('data.transactions'), 'id'));
        $this->assertSame($first->json('data.matched_count'), $again->json('data.matched_count'));
        $first->assertJsonPath('data.transactions.0.legacy_cash_flow_state', 'external_candidate');
        $again->assertJsonPath('data.transactions.0.legacy_cash_flow_state', 'external_candidate');
        // A subsequent historical inbound reference changes the current read state,
        // never the original command receipt or its historical matched_count.
        \App\Models\Transaction::create(['user_id' => $owner->id, 'date' => '2048-05-02',
            'type' => 'TRANSFER', 'amount' => '11.00', 'description' => 'Synthetic inbound evidence',
            'matched_transfer_id' => $ids[0]]);
        $current = $this->postJson(self::PATH, $payload)->assertOk()
            ->assertJsonPath('data.transactions.0.legacy_cash_flow_state', 'unresolved_transfer')
            ->assertJsonPath('data.transactions.1.legacy_cash_flow_state', 'external_candidate');
        $this->assertSame($ids, array_column($current->json('data.transactions'), 'id'));
        $this->assertSame($first->json('data.matched_count'), $current->json('data.matched_count'));
        $payload['transactions'][0]['description'] = 'Synthetic changed import';
        $this->assertPrivate($this->postJson(self::PATH, $payload)->assertUnprocessable());
        $this->assertDatabaseCount('transactions', 3);
        $this->assertDatabaseCount('legacy_transaction_import_receipts', 1);
    }

    public function test_operation_id_is_owner_scoped_and_foreign_accounts_are_rejected(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $payload = $this->payload($owner);
        Sanctum::actingAs($owner, ['*']);
        $first = $this->postJson(self::PATH, $payload)->assertCreated();
        Sanctum::actingAs($other, ['*']);
        $this->assertPrivate($this->postJson(self::PATH, $payload)->assertUnprocessable());
        $otherPayload = $this->payload($other, $payload['operation_id']);
        $second = $this->postJson(self::PATH, $otherPayload)->assertCreated()->assertJsonPath('data.replayed', false);
        $this->assertNotSame($first->json('data.transactions.0.id'), $second->json('data.transactions.0.id'));
        $this->assertDatabaseCount('transactions', 4);
        $this->assertDatabaseCount('legacy_transaction_import_receipts', 2);
    }

    public function test_anonymous_and_limited_tokens_cannot_create_receipts(): void
    {
        $owner = User::factory()->create();
        $payload = $this->payload($owner);
        $this->assertPrivate($this->postJson(self::PATH, $payload)->assertUnauthorized());
        Sanctum::actingAs($owner, ['issue-access-token']);
        $this->assertPrivate($this->postJson(self::PATH, $payload)->assertForbidden());
        $this->assertDatabaseCount('transactions', 0);
        $this->assertDatabaseCount('legacy_transaction_import_receipts', 0);
    }
}
