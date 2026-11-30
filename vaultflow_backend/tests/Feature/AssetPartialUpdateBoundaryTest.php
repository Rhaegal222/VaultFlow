<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class AssetPartialUpdateBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_partial_asset_updates_preserve_omitted_legacy_fields_and_canonical_balance(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $config = ['enabled' => true, 'annualRate' => 1.75, 'isCompound' => false, 'frequency' => 'monthly'];
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic initial account',
            'type' => 'LIQUIDITY', 'balance' => '32.18', 'tracking_enabled' => false,
            'interest_config' => $config]);
        $journal = app(LedgerJournal::class);
        $posting = $journal->post($owner, new ManualLedgerCommand('synthetic-open', LedgerOperation::Opening,
            $asset->id, new MinorAmount(731, 'EUR', 2), '2043-01-01'));
        $before = (array) DB::table('ledger_postings')->where('id', $posting->postingId)->first();

        $this->patchJson('/api/v1/assets/'.$asset->id, ['name' => 'Synthetic renamed account'])->assertOk();
        $asset->refresh();
        self::assertSame('Synthetic renamed account', $asset->name);
        self::assertSame('LIQUIDITY', $asset->type);
        self::assertSame('32.18', $asset->balance);
        self::assertFalse($asset->tracking_enabled);
        self::assertEquals($config, $asset->interest_config);
        $this->putJson('/api/v1/assets/'.$asset->id, ['tracking_enabled' => true])->assertOk();
        $asset->refresh();
        self::assertTrue($asset->tracking_enabled);
        self::assertSame('32.18', $asset->balance);
        self::assertEquals($config, $asset->interest_config);
        $this->patchJson('/api/v1/assets/'.$asset->id, ['interest_config' => null])->assertOk();
        self::assertNull($asset->refresh()->interest_config);
        self::assertSame('32.18', $asset->balance);
        self::assertSame(731, $journal->balance($owner, $asset->id)->minor);
        self::assertSame($before, (array) DB::table('ledger_postings')->where('id', $posting->postingId)->first());
        $this->assertDatabaseCount('ledger_postings', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_partial_update_preserves_owned_scope_and_explicit_zero_is_not_omission(): void
    {
        $owner = User::factory()->create();
        $foreign = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic legacy account',
            'type' => 'LIQUIDITY', 'balance' => '43.27', 'tracking_enabled' => false]);
        Sanctum::actingAs($foreign, ['*']);
        $this->patchJson('/api/v1/assets/'.$asset->id, ['balance' => 0])->assertForbidden();
        self::assertSame('43.27', $asset->refresh()->balance);
        Sanctum::actingAs($owner, ['*']);
        // Existing legacy compatibility only: explicit zero remains an
        // explicit legacy write, not a canonical posting or cutover grant.
        $this->patchJson('/api/v1/assets/'.$asset->id, ['balance' => 0])->assertOk();
        self::assertSame('0.00', $asset->refresh()->balance);
        self::assertSame('Synthetic legacy account', $asset->name);
        self::assertFalse($asset->tracking_enabled);
        $this->assertDatabaseCount('ledger_postings', 0);
        $this->assertDatabaseCount('transactions', 0);
    }
}
