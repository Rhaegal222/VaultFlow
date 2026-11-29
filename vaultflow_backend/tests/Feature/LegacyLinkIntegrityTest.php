<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Transactions\TransactionTransferMatchingService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class LegacyLinkIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function pair(): array
    {
        $owner = User::factory()->create();
        $a = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic debit account', 'type' => 'LIQUIDITY']);
        $b = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic credit account', 'type' => 'LIQUIDITY']);
        $out = Transaction::create(['user_id' => $owner->id, 'date' => '2049-06-01', 'amount' => '67.00',
            'currency' => 'EUR', 'type' => 'EXPENSE', 'description' => 'Synthetic debit', 'from_asset_id' => $a->id]);
        $in = Transaction::create(['user_id' => $owner->id, 'date' => '2049-06-02', 'amount' => '67.00',
            'currency' => 'EUR', 'type' => 'INCOME', 'description' => 'Synthetic credit', 'to_asset_id' => $b->id]);
        $this->assertSame(2, (new TransactionTransferMatchingService())->matchForUser($owner));
        return [$owner, $a, $b, $out, $in];
    }

    private function rejects(callable $write): void
    {
        try {
            DB::transaction($write);
            $this->fail('Protected legacy link was modified.');
        } catch (QueryException $e) {
            $this->assertSame('23514', $e->errorInfo[0]);
        }
    }

    public function test_direct_writes_and_asset_cascade_preserve_linked_legs(): void
    {
        [$owner, $a, $b, $out, $in] = $this->pair();
        $row = fn () => DB::table('transactions')->where('id', $out->id);
        $this->rejects(fn () => $row()->update(['amount' => '68.00']));
        $this->rejects(fn () => $row()->update(['matched_transfer_id' => null]));
        $this->rejects(fn () => $row()->delete());
        $this->rejects(fn () => DB::table('assets')->where('id', $a->id)->delete());

        Sanctum::actingAs($owner, ['*']);
        $this->deleteJson('/api/v1/assets/'.$b->id)->assertUnprocessable();
        $this->assertDatabaseHas('assets', ['id' => $a->id]);
        $this->assertDatabaseHas('assets', ['id' => $b->id]);
        $this->assertSame($in->id, $out->refresh()->matched_transfer_id);
        $this->assertSame($out->id, $in->refresh()->matched_transfer_id);
        $this->assertSame($a->id, $out->from_asset_id);
        $this->assertSame($b->id, $in->to_asset_id);

        $unused = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic unused account', 'type' => 'LIQUIDITY']);
        $this->deleteJson('/api/v1/assets/'.$unused->id)->assertOk();
        $this->assertDatabaseMissing('assets', ['id' => $unused->id]);
    }

    public function test_owner_cascade_is_not_replaced_by_legacy_link_guard(): void
    {
        [$owner, $a, $b, $out, $in] = $this->pair();
        $owner->delete();
        $this->assertDatabaseMissing('transactions', ['id' => $out->id]);
        $this->assertDatabaseMissing('transactions', ['id' => $in->id]);
    }
}
