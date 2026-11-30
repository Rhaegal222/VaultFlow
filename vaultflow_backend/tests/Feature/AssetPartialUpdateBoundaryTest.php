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
            $asset->id, new MinorAmount(731, 'EUR', 2), '2024-06-01'));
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

    public function test_enrolled_asset_denies_legacy_economic_changes_and_delete_without_mutation(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic enrolled account',
            'type' => 'LIQUIDITY', 'balance' => '83.16', 'tracking_enabled' => true]);
        $journal = app(LedgerJournal::class);
        $receipt = $journal->post($owner, new ManualLedgerCommand('synthetic-opening-boundary', LedgerOperation::Opening,
            $asset->id, new MinorAmount(583, 'EUR', 2), '2024-06-01'));
        $before = (array) DB::table('ledger_postings')->where('id', $receipt->postingId)->first();
        $url = '/api/v1/assets/'.$asset->id;
        foreach ([['balance' => '0.00'], ['type' => 'PHYSICAL'], ['balance' => '92.13', 'name' => 'Must not persist'],
            ['crypto_config' => ['coin_id' => 'synthetic', 'symbol' => 'SYN', 'quantity' => 3, 'cost_basis' => 17]]] as $change) {
            $this->patchJson($url, $change)->assertUnprocessable();
            $asset->refresh();
            self::assertSame('83.16', $asset->balance);
            self::assertSame('LIQUIDITY', $asset->type);
            self::assertSame('Synthetic enrolled account', $asset->name);
            self::assertNull($asset->crypto_config);
        }
        // Unchanged echoed economic fields do not prevent metadata updates.
        $this->patchJson($url, ['balance' => '83.16', 'type' => 'LIQUIDITY', 'name' => 'Synthetic renamed'])->assertOk();
        $this->deleteJson($url)->assertUnprocessable();
        $this->assertDatabaseHas('assets', ['id' => $asset->id, 'name' => 'Synthetic renamed']);
        self::assertSame(583, $journal->balance($owner, $asset->id)->minor);
        self::assertSame($before, (array) DB::table('ledger_postings')->where('id', $receipt->postingId)->first());
        $this->assertDatabaseCount('ledger_accounts', 1);
        $this->assertDatabaseCount('ledger_postings', 1);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_statement_only_account_cannot_be_deleted_but_unreferenced_legacy_asset_can(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic documentary account', 'type' => 'LIQUIDITY']);
        $free = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic unused account', 'type' => 'LIQUIDITY']);
        $text = "Trade Republic\nStatement\nPeriod: 2024-07-01 - 2024-07-31\nCurrency: EUR\nOpening balance: 13.00\nClosing balance: 11.63\nTotal credits: 0.00\nTotal debits: 1.37\n2024-07-09|card_payment|Synthetic movement|-1.37|11.63||";
        $document = app(\App\Services\Documents\DocumentIngestionService::class)->ingest($owner,
            \Illuminate\Http\UploadedFile::fake()->createWithContent('synthetic-statement.txt', $text));
        app(\App\Services\Documents\DocumentProcessingService::class)->process($owner, $document->id);
        app(\App\Services\Documents\DocumentReviewService::class)->decide($owner, $document->id, 1, 'confirm');
        $import = app(\App\Services\Reconciliation\StatementImportApplication::class)->import($owner, $document->id, 1, $asset->id);
        $this->deleteJson('/api/v1/assets/'.$asset->id)->assertUnprocessable();
        $this->assertDatabaseHas('assets', ['id' => $asset->id]);
        $this->assertDatabaseHas('statement_imports', ['id' => $import->id, 'asset_id' => $asset->id]);
        $this->assertDatabaseCount('statement_import_rows', 1);
        $this->assertDatabaseCount('ledger_accounts', 0);
        $this->assertDatabaseCount('ledger_postings', 0);
        $this->deleteJson('/api/v1/assets/'.$free->id)->assertOk();
        $this->assertDatabaseMissing('assets', ['id' => $free->id]);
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
