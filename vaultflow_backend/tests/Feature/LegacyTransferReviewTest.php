<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Transaction;
use App\Services\Transactions\TransactionTransferMatchingService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\QueryException;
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

    public function test_quarantine_binds_review_and_both_reciprocal_legs_without_unlink(): void
    {
        $owner = User::factory()->create();
        $a = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic A', 'type' => 'LIQUIDITY']);
        $b = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic B', 'type' => 'LIQUIDITY']);
        $out = $this->movement($owner, ['type' => 'EXPENSE', 'from_asset_id' => $a->id]);
        $in = $this->movement($owner, ['to_asset_id' => $b->id]);
        $matcher = new TransactionTransferMatchingService();
        $this->assertSame(2, $matcher->matchForUser($owner));
        Sanctum::actingAs($owner, ['*']);
        $review = '/api/v1/transactions/'.$out->id.'/legacy-transfer-review';
        $path = '/api/v1/transactions/'.$out->id.'/legacy-transfer-quarantine';
        $operation = (string) Str::uuid();
        $this->postJson($review, ['operation_id' => $operation, 'reason' => 'Synthetic hold'])->assertCreated();
        $payload = ['review_operation_id' => $operation];
        $first = $this->postJson($path, $payload)->assertCreated()->assertJsonPath('data.cash_flow_changed', false)
            ->assertJsonPath('data.unlink_applied', false);
        $this->assertStringContainsString('no-store', $first->headers->get('Cache-Control'));
        $this->postJson($path, $payload)->assertOk()->assertJsonPath('data.replayed', true);
        $this->getJson($review)->assertOk()->assertJsonPath('data.quarantined', true);
        $this->getJson('/api/v1/transactions/'.$in->id.'/legacy-transfer-review')->assertOk()->assertJsonPath('data.quarantined', true);
        $this->assertDatabaseCount('legacy_transfer_quarantine', 2);
        $this->assertSame(0, $matcher->matchForUser($owner));
        $this->assertSame($in->id, $out->refresh()->matched_transfer_id);
        $this->assertSame($out->id, $in->refresh()->matched_transfer_id);
        $this->assertTrue($out->is_internal_transfer);
        $this->assertSame('71.00', $out->amount);
        $this->assertDatabaseCount('transactions', 2);
        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->postJson($path, $payload)->assertUnprocessable();
        $this->assertDatabaseCount('legacy_transfer_quarantine', 2);
    }

    public function test_quarantine_refuses_stale_review_and_unresolved_scope(): void
    {
        $owner = User::factory()->create();
        $row = $this->movement($owner, ['is_internal_transfer' => true]);
        Sanctum::actingAs($owner, ['*']);
        $review = '/api/v1/transactions/'.$row->id.'/legacy-transfer-review';
        $path = '/api/v1/transactions/'.$row->id.'/legacy-transfer-quarantine';
        $operation = (string) Str::uuid();
        $this->postJson($review, ['operation_id' => $operation, 'reason' => 'Synthetic hold'])->assertCreated();
        (new \App\Services\Reconciliation\TransferWindowRegistry())->record($owner, 4, 0, 'Synthetic changed policy');
        $this->postJson($path, ['review_operation_id' => $operation])->assertUnprocessable();
        $this->assertDatabaseCount('legacy_transfer_quarantine', 0);
        $this->movement($owner, ['matched_transfer_id' => $row->id]);
        $other = (string) Str::uuid();
        $this->postJson($review, ['operation_id' => $other, 'reason' => 'Synthetic anomaly'])->assertCreated();
        $this->postJson($path, ['review_operation_id' => $other])->assertUnprocessable();
        $this->assertDatabaseCount('legacy_transfer_quarantine', 0);
    }

    private function rejectsSql(callable $write): void
    {
        try {
            DB::transaction($write);
            $this->fail('Invalid direct write was accepted.');
        } catch (QueryException $e) {
            $this->assertSame('23514', $e->errorInfo[0]);
        }
    }

    public function test_sql_guards_preserve_review_and_hold_and_prevent_new_inbound_links(): void
    {
        $owner = User::factory()->create();
        $row = $this->movement($owner, ['is_internal_transfer' => true]);
        $service = new \App\Services\Transactions\LegacyTransferReview();
        $operation = (string) Str::uuid();
        $service->request($owner, $row->id, $operation, 'Synthetic protected review');
        $service->quarantine($owner, $row->id, $operation);
        DB::statement('SET CONSTRAINTS p2_legacy_quarantine_group IMMEDIATE');
        $review = fn () => DB::table('legacy_transfer_review_requests')->where('operation_id', $operation);
        $hold = fn () => DB::table('legacy_transfer_quarantine')->where('movement_id', $row->id);
        $this->rejectsSql(fn () => $review()->update(['encrypted_evidence' => 'Synthetic invalid replacement']));
        $this->rejectsSql(fn () => $review()->delete());
        $this->rejectsSql(fn () => $hold()->update(['created_at' => now()->addDay()]));
        $this->rejectsSql(fn () => $hold()->delete());
        $this->rejectsSql(fn () => $this->movement($owner, ['matched_transfer_id' => $row->id]));
        $plain = $this->movement($owner);
        $this->rejectsSql(fn () => DB::table('legacy_transfer_quarantine')->insert([
            'user_id' => $owner->id, 'movement_id' => $plain->id,
            'review_operation_id' => $operation, 'created_at' => now(),
        ]));
        $this->assertDatabaseCount('legacy_transfer_quarantine', 1);
        $this->assertDatabaseCount('legacy_transfer_review_requests', 1);
        $owner->delete();
        $this->assertDatabaseCount('legacy_transfer_quarantine', 0);
        $this->assertDatabaseCount('legacy_transfer_review_requests', 0);
    }

    public function test_deferred_group_constraint_rejects_partial_pair(): void
    {
        $owner = User::factory()->create();
        $a = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic debit', 'type' => 'LIQUIDITY']);
        $b = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic credit', 'type' => 'LIQUIDITY']);
        $out = $this->movement($owner, ['type' => 'EXPENSE', 'from_asset_id' => $a->id]);
        $in = $this->movement($owner, ['to_asset_id' => $b->id]);
        $this->assertSame(2, (new TransactionTransferMatchingService())->matchForUser($owner));
        $service = new \App\Services\Transactions\LegacyTransferReview();
        $operation = (string) Str::uuid();
        $service->request($owner, $out->id, $operation, 'Synthetic pair review');
        $this->rejectsSql(function () use ($owner, $out, $operation): void {
            DB::table('legacy_transfer_quarantine')->insert([
                'user_id' => $owner->id, 'movement_id' => $out->id,
                'review_operation_id' => $operation, 'created_at' => now(),
            ]);
            DB::statement('SET CONSTRAINTS p2_legacy_quarantine_group IMMEDIATE');
        });
        $this->assertDatabaseCount('legacy_transfer_quarantine', 0);
        $service->quarantine($owner, $out->id, $operation);
        DB::statement('SET CONSTRAINTS p2_legacy_quarantine_group IMMEDIATE');
        $this->assertDatabaseCount('legacy_transfer_quarantine', 2);
    }
}
