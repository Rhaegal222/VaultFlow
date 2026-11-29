<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class LegacyTransferReviewTest extends TestCase
{
    use RefreshDatabase;

    private function movement(User $owner, array $overrides = []): Transaction
    {
        return Transaction::create(array_replace(['user_id' => $owner->id, 'date' => '2047-09-02',
            'amount' => '71.00', 'currency' => 'EUR', 'type' => 'INCOME',
            'description' => 'Synthetic review movement'], $overrides));
    }

    public function test_review_receipt_is_historical_private_and_does_not_unlink(): void
    {
        $owner = User::factory()->create();
        $row = $this->movement($owner, ['is_internal_transfer' => true]);
        $path = '/api/v1/transactions/'.$row->id.'/legacy-transfer-review';
        Sanctum::actingAs($owner, ['*']);
        $this->getJson($path)->assertOk()->assertJsonPath('data.link_state', 'flag_only')
            ->assertJsonPath('data.qualified', false);
        $payload = ['operation_id' => (string) Str::uuid(), 'reason' => 'Synthetic reason'];
        $first = $this->postJson($path, $payload)->assertCreated()->assertJsonPath('data.unlink_applied', false);
        $this->assertStringContainsString('no-store', $first->headers->get('Cache-Control'));
        $again = $this->postJson($path, $payload)->assertOk()->assertJsonPath('data.replayed', true);
        $this->assertSame($first->json('data.historical_snapshot'), $again->json('data.historical_snapshot'));
        $this->postJson($path, array_replace($payload, ['reason' => 'Synthetic changed reason']))->assertUnprocessable();
        $this->assertDatabaseCount('legacy_transfer_review_requests', 1);
        $encrypted = DB::table('legacy_transfer_review_requests')->value('encrypted_evidence');
        $this->assertStringNotContainsString($row->id, $encrypted);
        $this->assertStringNotContainsString($payload['reason'], $encrypted);
        $this->assertTrue($row->refresh()->is_internal_transfer);
        $this->assertSame('71.00', $row->amount);
        $this->assertNull($row->matched_transfer_id);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_inbound_anomaly_is_visible_without_foreign_data_or_mutation(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $row = $this->movement($owner);
        $foreign = $this->movement($other, ['matched_transfer_id' => $row->id]);
        $path = '/api/v1/transactions/'.$row->id.'/legacy-transfer-review';
        Sanctum::actingAs($owner, ['*']);
        $response = $this->getJson($path)->assertOk()->assertJsonPath('data.link_state', 'requires_review')
            ->assertJsonPath('data.owned_inbound_ids', []);
        $this->assertStringNotContainsString($foreign->id, $response->getContent());
        Sanctum::actingAs($other, ['*']);
        $this->getJson($path)->assertNotFound();
        $this->postJson($path, ['operation_id' => (string) Str::uuid(), 'reason' => 'Synthetic foreign request'])->assertNotFound();
        Sanctum::actingAs($owner, ['issue:2fa']);
        $this->getJson($path)->assertForbidden();
        $this->assertDatabaseCount('legacy_transfer_review_requests', 0);
    }

    public function test_unlinked_movement_is_not_implicitly_classified(): void
    {
        $owner = User::factory()->create();
        $row = $this->movement($owner);
        Sanctum::actingAs($owner, ['*']);
        $path = '/api/v1/transactions/'.$row->id.'/legacy-transfer-review';
        $this->getJson($path)->assertOk()->assertJsonPath('data.link_state', 'unlinked');
        $this->postJson($path, ['operation_id' => (string) Str::uuid(), 'reason' => 'Synthetic request'])->assertUnprocessable();
        $this->assertDatabaseCount('legacy_transfer_review_requests', 0);
    }
}
