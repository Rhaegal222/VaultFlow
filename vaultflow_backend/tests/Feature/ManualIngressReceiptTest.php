<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Accounting\ManualIngressDeclaration;
use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\PostingRequest;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class ManualIngressReceiptTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic receipt account', 'type' => 'LIQUIDITY']);
        $journal = app(LedgerJournal::class);
        $opening = $journal->post($owner, new ManualLedgerCommand('ordinary-opening', LedgerOperation::Opening,
            $asset->id, new MinorAmount(293, 'EUR', 2), '2024-10-01'));
        $id = (string) Str::uuid();
        $declaration = ManualIngressDeclaration::fromFields(['version' => 1, 'operation_id' => $id,
            'kind' => 'deposit', 'asset_id' => $asset->id, 'amount_minor' => '41', 'currency' => 'EUR',
            'scale' => 2, 'booked_on' => '2024-10-02', 'counter_asset_id' => null,
            'expected_current_minor' => null, 'confirmed' => true]);
        $key = 'manual.v1:'.hash('sha256', json_encode([1, 'manual_ingress_operation', (int) $owner->id, $id], JSON_THROW_ON_ERROR));
        $digest = hash('sha256', json_encode([1, 'manual_ingress_journal', (int) $owner->id, $id,
            $declaration->declarationDigest], JSON_THROW_ON_ERROR));
        $posting = ['id' => (string) Str::uuid(), 'user_id' => $owner->id, 'operation_key' => $key,
            'payload_digest' => $digest, 'kind' => 'deposit', 'asset_id' => $asset->id, 'delta_minor' => 41,
            'currency' => 'EUR', 'currency_scale' => 2, 'booked_on' => '2024-10-02', 'effective_on' => '2024-10-02',
            'provenance' => 'manual_declared', 'contract_version' => 1];
        $receipt = ['user_id' => $owner->id, 'operation_id' => $id, 'declaration_digest' => $declaration->declarationDigest,
            'operation_key' => $key, 'journal_digest' => $digest, 'kind' => 'deposit', 'posting_id' => $posting['id'],
            'contract_version' => 1];
        return [$owner, $asset, $journal, $opening, $posting, $receipt, $declaration];
    }

    private function rejectsSql(\Closure $operation, array $codes): void
    {
        try {
            DB::transaction($operation);
            self::fail('Invalid manual receipt operation accepted.');
        } catch (QueryException $error) {
            self::assertContains((string) $error->getCode(), $codes);
        }
    }

    public function test_reserved_manual_receipt_requires_exact_posting_and_is_immutable(): void
    {
        [$owner, $asset, $journal, $opening, $posting, $receipt] = $this->fixture();
        $this->rejectsSql(function () use ($posting): void {
            DB::table('ledger_postings')->insert($posting);
            DB::statement('SET CONSTRAINTS ledger_manual_receipt_required IMMEDIATE');
        }, ['23514']);
        $this->assertDatabaseCount('ledger_postings', 1);
        $this->rejectsSql(fn () => DB::table('manual_ingress_receipts')->insert($receipt), ['23503']);
        // Direct synthetic relational fixture, NOT authenticated ingress.
        DB::table('ledger_postings')->insert($posting);
        foreach ([
            ['operation_id' => (string) Str::uuid()], ['declaration_digest' => str_repeat('a', 64)],
            ['journal_digest' => str_repeat('b', 64)], ['kind' => 'withdrawal'],
            ['posting_id' => $opening->postingId], ['user_id' => User::factory()->create()->id],
        ] as $invalid) {
            $this->rejectsSql(fn () => DB::table('manual_ingress_receipts')->insert(array_replace($receipt, $invalid)), ['23503', '23514']);
        }
        DB::table('manual_ingress_receipts')->insert($receipt);
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required IMMEDIATE');
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required DEFERRED');
        $this->rejectsSql(fn () => DB::table('manual_ingress_receipts')->insert($receipt), ['23505']);
        $this->rejectsSql(fn () => DB::table('manual_ingress_receipts')->update(['kind' => 'withdrawal']), ['23514']);
        $this->rejectsSql(fn () => DB::table('manual_ingress_receipts')->delete(), ['23514']);
        $this->rejectsSql(fn () => DB::statement('TRUNCATE manual_ingress_receipts'), ['23514']);
        $this->assertDatabaseCount('manual_ingress_receipts', 1);
        $this->assertDatabaseCount('ledger_postings', 2);
        self::assertSame(334, $journal->balance($owner, $asset->id)->minor);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_generic_journal_cannot_issue_or_adopt_manual_namespace(): void
    {
        [$owner, $asset, $journal, $opening, $posting, $receipt] = $this->fixture();
        $key = $receipt['operation_key'];
        $command = new ManualLedgerCommand($key, LedgerOperation::Deposit, $asset->id,
            new MinorAmount(41, 'EUR', 2), '2024-10-02');
        $movement = (string) Str::uuid();
        $request = new PostingRequest((int) $owner->id, $movement, (string) Str::uuid(), $key, str_repeat('a', 64));
        foreach ([
            fn () => $journal->post($owner, $command),
            fn () => $journal->prepareReconciledTransfer($owner, $movement, $key),
            fn () => $journal->prepareStatementMovement($owner, $movement, $key),
            fn () => $journal->postStatementMovement($request),
            fn () => $journal->reverse($owner, $opening->postingId, $key, '2024-10-02', 'Synthetic correction'),
            fn () => $journal->reverseInvalidated($owner, $opening->postingId, $key, '2024-10-02', 'Synthetic correction'),
        ] as $attempt) {
            try {
                $attempt();
                self::fail('Generic journal accepted reserved manual key.');
            } catch (ValidationException $error) {
                self::assertSame(['Reserved manual operation key requires the dedicated ingress contract.'], $error->errors()['ledger']);
            }
        }
        DB::table('ledger_postings')->insert($posting);
        DB::table('manual_ingress_receipts')->insert($receipt);
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required IMMEDIATE');
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required DEFERRED');
        try {
            $journal->post($owner, $command);
            self::fail('Generic replay adopted reserved manual receipt.');
        } catch (ValidationException $error) {
            self::assertSame(['Reserved manual operation key requires the dedicated ingress contract.'], $error->errors()['ledger']);
        }
        $this->assertDatabaseCount('ledger_postings', 2);
        $this->assertDatabaseCount('manual_ingress_receipts', 1);
    }

    public function test_migration_refuses_historical_reserved_key_without_adoption(): void
    {
        $migration = require database_path('migrations/2026_11_30_233300_create_manual_ingress_receipts.php');
        $migration->down();
        [$owner, $asset, $journal, $opening, $posting] = $this->fixture();
        DB::table('ledger_postings')->insert($posting);
        $this->rejectsSql(fn () => $migration->up(), ['23514']);
        $this->assertDatabaseHas('ledger_postings', ['id' => $posting['id'], 'operation_key' => $posting['operation_key']]);
        self::assertSame(334, $journal->balance($owner, $asset->id)->minor);
    }

    public function test_migration_rebuilds_after_tables_are_removed_but_functions_survive(): void
    {
        self::assertSame('testing', app()->environment());
        self::assertSame('pgsql', config('database.default'));
        self::assertSame('vaultflow_test', config('database.connections.pgsql.database'));
        self::assertEmpty(config('database.connections.pgsql.url'));
        $this->assertDatabaseCount('manual_ingress_receipts', 0);
        $this->assertDatabaseCount('ledger_postings', 0);

        // Model the empty test-schema table-only cleanup performed by migrate:fresh.
        // Leave both functions installed deliberately; RefreshDatabase rolls back
        // this transactional DDL. Never bypass triggers or remove any receipt.
        DB::statement('DROP TRIGGER ledger_manual_receipt_required ON ledger_postings');
        DB::statement('DROP TABLE manual_ingress_receipts');
        DB::statement('ALTER TABLE ledger_postings DROP CONSTRAINT ledger_manual_reserved_shape, DROP CONSTRAINT ledger_manual_receipt_ref_unique');
        self::assertNotNull(DB::selectOne("SELECT to_regprocedure('p3_require_manual_ingress_receipt()')::text AS name")->name);
        self::assertNotNull(DB::selectOne("SELECT to_regprocedure('p3_guard_manual_ingress_receipt()')::text AS name")->name);

        $migration = require database_path('migrations/2026_11_30_233300_create_manual_ingress_receipts.php');
        $migration->up();
        [$owner, $asset, $journal, $opening, $posting, $receipt] = $this->fixture();
        $this->rejectsSql(function () use ($posting): void {
            DB::table('ledger_postings')->insert($posting);
            DB::statement('SET CONSTRAINTS ledger_manual_receipt_required IMMEDIATE');
        }, ['23514']);
        DB::table('ledger_postings')->insert($posting);
        DB::table('manual_ingress_receipts')->insert($receipt);
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required IMMEDIATE');
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required DEFERRED');
        $this->rejectsSql(fn () => DB::table('manual_ingress_receipts')->delete(), ['23514']);
        $this->assertDatabaseCount('manual_ingress_receipts', 1);
        self::assertSame(334, $journal->balance($owner, $asset->id)->minor);
    }

    public function test_persisted_receipt_identity_rejects_semantic_mismatch_despite_relational_link(): void
    {
        [$owner, $asset, $journal, $opening, $posting, $receipt, $declaration] = $this->fixture();
        // SQL relationship authenticates neither the declaration nor the economic delta.
        $posting['delta_minor'] = 42;
        DB::table('ledger_postings')->insert($posting);
        DB::table('manual_ingress_receipts')->insert($receipt);
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required IMMEDIATE');
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required DEFERRED');
        $stored = DB::table('manual_ingress_receipts')->where('posting_id', $posting['id'])->first();
        $row = DB::table('ledger_postings')->where('id', $posting['id'])->first();
        $check = app(\App\Services\Accounting\ManualIngressIdentity::class);
        self::assertSame(['operation_key' => $receipt['operation_key'], 'journal_digest' => $receipt['journal_digest']],
            $check->keys((int) $owner->id, $declaration));
        self::assertFalse($check->matches((int) $owner->id, $declaration, $stored, $row));
        // Compare a corrected in-memory projection only; immutable history remains untouched.
        $row->delta_minor = 41;
        self::assertTrue($check->matches((int) $owner->id, $declaration, $stored, $row));
        self::assertSame(335, $journal->balance($owner, $asset->id)->minor);
        $this->assertDatabaseCount('manual_ingress_receipts', 1);
    }

    public function test_locked_history_distinguishes_absent_exact_and_conflicting_request(): void
    {
        [$owner, $asset, $journal, $opening, $posting, $receipt, $d] = $this->fixture();
        $history = app(\App\Services\Accounting\ManualIngressHistory::class);
        self::assertNull($history->inspectLocked($owner, $d));
        DB::table('ledger_postings')->insert($posting);
        $this->rejectHistory(fn () => $history->inspectLocked($owner, $d));
        DB::table('manual_ingress_receipts')->insert($receipt);
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required IMMEDIATE');
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required DEFERRED');
        self::assertSame($posting['id'], $history->inspectLocked($owner, $d));
        // A later ordinary movement cannot turn a historical receipt into a new operation.
        $journal->post($owner, new ManualLedgerCommand('later-ordinary', LedgerOperation::Deposit,
            $asset->id, new MinorAmount(7, 'EUR', 2), '2024-10-03'));
        self::assertSame($posting['id'], $history->inspectLocked($owner, $d));
        $changed = $this->historyDeclaration($d, $asset->id, '42');
        $this->rejectHistory(fn () => $history->inspectLocked($owner, $changed));
        $this->assertDatabaseCount('manual_ingress_receipts', 1);
        $this->assertDatabaseCount('ledger_postings', 3);
        self::assertSame(341, $journal->balance($owner, $asset->id)->minor);
        $this->assertDatabaseCount('transactions', 0);
    }

    public function test_locked_history_keeps_owner_and_both_account_legs_scoped(): void
    {
        [$owner, $asset, $journal, $opening, $posting, $receipt, $d] = $this->fixture();
        DB::table('ledger_postings')->insert($posting);
        DB::table('manual_ingress_receipts')->insert($receipt);
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required IMMEDIATE');
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required DEFERRED');
        $history = app(\App\Services\Accounting\ManualIngressHistory::class);
        $other = User::factory()->create();
        $otherAsset = Asset::create(['user_id' => $other->id, 'name' => 'Synthetic peer account', 'type' => 'LIQUIDITY']);
        $this->rejectHistory(fn () => $history->inspectLocked($other, $d));
        self::assertNull($history->inspectLocked($other, $this->historyDeclaration($d, $otherAsset->id, '41')));
        $transfer = ManualIngressDeclaration::fromFields(['version' => 1, 'operation_id' => (string) Str::uuid(),
            'kind' => 'transfer', 'asset_id' => $asset->id, 'amount_minor' => '9', 'currency' => 'EUR',
            'scale' => 2, 'booked_on' => '2024-10-04', 'counter_asset_id' => $otherAsset->id,
            'expected_current_minor' => null, 'confirmed' => true]);
        $this->rejectHistory(fn () => $history->inspectLocked($owner, $transfer));
        self::assertSame($posting['id'], $history->inspectLocked($owner, $d));
        $this->assertDatabaseCount('ledger_postings', 2);
        $this->assertDatabaseCount('manual_ingress_receipts', 1);
    }

    public function test_locked_history_refuses_relationally_valid_wrong_economic_delta(): void
    {
        [$owner, $asset, $journal, $opening, $posting, $receipt, $d] = $this->fixture();
        $posting['delta_minor'] = 42;
        DB::table('ledger_postings')->insert($posting);
        DB::table('manual_ingress_receipts')->insert($receipt);
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required IMMEDIATE');
        DB::statement('SET CONSTRAINTS ledger_manual_receipt_required DEFERRED');
        $history = app(\App\Services\Accounting\ManualIngressHistory::class);
        $this->rejectHistory(fn () => $history->inspectLocked($owner, $d));
        $this->assertDatabaseCount('manual_ingress_receipts', 1);
        $this->assertDatabaseCount('ledger_postings', 2);
        self::assertSame(335, $journal->balance($owner, $asset->id)->minor);
    }

    private function historyDeclaration(ManualIngressDeclaration $d, string $assetId, string $amount): ManualIngressDeclaration
    {
        return ManualIngressDeclaration::fromFields(['version' => 1, 'operation_id' => $d->operationId,
            'kind' => 'deposit', 'asset_id' => $assetId, 'amount_minor' => $amount, 'currency' => 'EUR',
            'scale' => 2, 'booked_on' => $d->bookedOn, 'counter_asset_id' => null,
            'expected_current_minor' => null, 'confirmed' => true]);
    }

    private function rejectHistory(\Closure $attempt): void
    {
        try {
            $attempt();
            self::fail('Conflicting or foreign manual history accepted.');
        } catch (ValidationException $error) {
            self::assertSame(['Manual ingress history conflicts or account scope is invalid.'], $error->errors()['ledger']);
        }
    }
}
