<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\Transaction;
use App\Models\User;
use App\Repositories\TransactionRepository;
use App\Services\Accounting\LedgerJournal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class TransactionPartialUpdateBoundaryTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic manual account', 'type' => 'LIQUIDITY']);
        $row = Transaction::create(['user_id' => $owner->id, 'date' => '2024-08-03',
            'value_date' => '2024-08-05', 'amount' => '27.46', 'currency' => 'EUR',
            'type' => 'EXPENSE', 'description' => 'Synthetic original description', 'category_id' => 'synthetic-category',
            'from_asset_id' => $asset->id, 'is_reconciled' => true, 'import_source' => 'SYNTHETIC',
            'import_ref' => 'synthetic-row-ref', 'notes' => 'Synthetic original note']);

        return [$owner, $asset, $row];
    }

    public function test_partial_legacy_update_preserves_omitted_fields_and_canonical_history(): void
    {
        [$owner, $asset, $row] = $this->fixture();
        Sanctum::actingAs($owner, ['*']);
        $journal = app(LedgerJournal::class);
        $posting = $journal->post($owner, new ManualLedgerCommand('synthetic-opening', LedgerOperation::Opening,
            $asset->id, new MinorAmount(867, 'EUR', 2), '2024-08-01'));
        $before = (array) DB::table('ledger_postings')->where('id', $posting->postingId)->first();
        // Compare persisted PostgreSQL representations, not pre-insert casts.
        $original = $row->refresh()->getRawOriginal();
        $url = '/api/v1/transactions/'.$row->id;
        $this->patchJson($url, ['description' => 'Synthetic revised description'])->assertOk();
        $row->refresh();
        self::assertSame('Synthetic revised description', $row->description);
        foreach (['date', 'value_date', 'amount', 'currency', 'type', 'category_id', 'from_asset_id',
            'to_asset_id', 'is_reconciled', 'import_source', 'import_ref', 'notes'] as $field) {
            self::assertSame($original[$field], $row->getRawOriginal($field), $field);
        }
        $this->putJson($url, ['notes' => null, 'is_reconciled' => false])->assertOk();
        $row->refresh();
        self::assertNull($row->notes);
        self::assertFalse($row->is_reconciled);
        self::assertSame('27.46', $row->amount);
        self::assertSame('EUR', $row->currency);
        self::assertSame($asset->id, $row->from_asset_id);
        self::assertSame(867, $journal->balance($owner, $asset->id)->minor);
        self::assertSame($before, (array) DB::table('ledger_postings')->where('id', $posting->postingId)->first());
        $this->assertDatabaseCount('ledger_postings', 1);
        $this->assertDatabaseCount('transactions', 1);
    }

    public function test_partial_legacy_update_rejects_foreign_scope_and_identity_mutation(): void
    {
        [$owner, $asset, $row] = $this->fixture();
        $other = User::factory()->create();
        $foreign = Asset::create(['user_id' => $other->id, 'name' => 'Synthetic foreign account', 'type' => 'LIQUIDITY']);
        $url = '/api/v1/transactions/'.$row->id;
        Sanctum::actingAs($other, ['*']);
        $this->patchJson($url, ['notes' => 'Denied'])->assertForbidden();
        Sanctum::actingAs($owner, ['*']);
        $this->patchJson($url, ['from_asset_id' => $foreign->id])->assertUnprocessable();
        $repository = app(TransactionRepository::class);
        try {
            $repository->update($row, ['id' => (string) \Illuminate\Support\Str::uuid()]);
            self::fail('Legacy identity changed.');
        } catch (ValidationException) {
            self::assertTrue(true);
        }
        $row->refresh();
        self::assertSame($asset->id, $row->from_asset_id);
        self::assertSame('Synthetic original note', $row->notes);
        $this->assertDatabaseCount('transactions', 1);
        $this->assertDatabaseCount('ledger_postings', 0);
    }
}
