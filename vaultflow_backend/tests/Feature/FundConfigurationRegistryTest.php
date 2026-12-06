<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\FundConfigurationRegistry;
use App\Services\Accounting\LedgerJournal;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class FundConfigurationRegistryTest extends TestCase
{
    use RefreshDatabase;

    private function account(User $owner, string $key, string $currency = 'EUR'): Asset
    {
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic fund account', 'type' => 'LIQUIDITY']);
        app(LedgerJournal::class)->post($owner, new ManualLedgerCommand($key, LedgerOperation::Opening,
            $asset->id, new MinorAmount(293, $currency, 2), '2024-01-01'));
        return $asset;
    }

    private function configuration(User $owner, Asset $source): array
    {
        return ['user_id' => $owner->id, 'fund_id' => (string) Str::uuid(), 'version' => 1,
            'effective_month' => '2024-02-01', 'status' => 'active', 'mode' => 'reservation',
            'source_asset_id' => $source->id, 'destination_asset_id' => null, 'currency' => 'EUR',
            'currency_scale' => 2, 'target_minor' => 47];
    }

    private function insert(array $row): void
    {
        // Synthetic SQL fixture, not an application writer or permission.
        DB::table('fund_configuration_versions')->insert($row);
    }

    private function reject(callable $attempt, string $state): void
    {
        try {
            DB::transaction($attempt, 1);
            self::fail('Invalid fund history operation accepted.');
        } catch (QueryException $error) {
            self::assertSame($state, (string) $error->getCode());
        }
    }

    public function test_owned_version_history_and_archive_preserve_configuration_without_posting(): void
    {
        $owner = User::factory()->create();
        $foreign = User::factory()->create();
        $source = $this->account($owner, 'synthetic-open-source');
        $destination = $this->account($owner, 'synthetic-open-destination');
        $base = $this->configuration($owner, $source);
        $registry = app(FundConfigurationRegistry::class);
        $this->insert($base);
        $next = array_replace($base, ['version' => 2, 'effective_month' => '2024-03-01',
            'mode' => 'transfer', 'destination_asset_id' => $destination->id, 'target_minor' => 89]);
        $this->insert($next);
        $archive = array_replace($next, ['version' => 3, 'effective_month' => '2024-04-01', 'status' => 'archived']);
        $this->insert($archive);

        self::assertNull($registry->effective($owner, $base['fund_id'], '2024-01'));
        self::assertNull($registry->effective($foreign, $base['fund_id'], '2024-03'));
        $old = $registry->effective($owner, $base['fund_id'], '2024-02');
        self::assertSame(1, $old['version']);
        self::assertSame('reservation', $old['mode']);
        self::assertSame('47', $old['target_minor']);
        $current = $registry->effective($owner, $base['fund_id'], '2024-03');
        self::assertSame(2, $current['version']);
        self::assertSame($destination->id, $current['destination_asset_id']);
        self::assertSame('89', $current['target_minor']);
        $archived = $registry->effective($owner, $base['fund_id'], '2024-05');
        self::assertSame(3, $archived['version']);
        self::assertSame('archived', $archived['status']);
        self::assertSame('89', $archived['target_minor']);
        self::assertNull($archived['actual_allocated_minor']);
        self::assertNull($archived['available_liquidity_minor']);
        self::assertFalse($archived['posting_authority']);
        self::assertFalse($archived['reservation_authority']);
        $this->reject(fn () => $this->insert(array_replace($archive, ['version' => 4,
            'effective_month' => '2024-05-01', 'status' => 'active'])), '23514');
        $this->reject(fn () => DB::table('fund_configuration_versions')->where('fund_id', $base['fund_id'])
            ->update(['target_minor' => 1]), '23514');
        $this->reject(fn () => DB::table('fund_configuration_versions')->where('fund_id', $base['fund_id'])->delete(), '23514');
        // FK refusal alone does not prove the immutable trigger. Check both
        // the incomplete relation set and the explicit dependency-complete set.
        $this->reject(fn () => DB::statement('TRUNCATE fund_configuration_versions'), '0A000');
        $this->reject(fn () => DB::statement('TRUNCATE fund_configuration_versions, fund_allocation_periods, fund_allocation_declarations'), '23514');
        $this->assertDatabaseCount('fund_configuration_versions', 3);
        $this->assertDatabaseCount('ledger_postings', 2);
        $this->assertDatabaseCount('transactions', 0);
        self::assertSame(293, app(LedgerJournal::class)->balance($owner, $source->id)->minor);
        self::assertSame(293, app(LedgerJournal::class)->balance($owner, $destination->id)->minor);
    }

    public function test_invalid_sequence_mode_scope_and_denomination_fail_closed(): void
    {
        $owner = User::factory()->create();
        $foreign = User::factory()->create();
        $source = $this->account($owner, 'synthetic-open-source');
        $foreignAsset = $this->account($foreign, 'synthetic-open-foreign');
        $otherCurrency = $this->account($owner, 'synthetic-open-currency', 'USD');
        $base = $this->configuration($owner, $source);
        foreach ([
            [['version' => 2], '23514'],
            [['status' => 'archived'], '23514'],
            [['mode' => 'transfer'], '23514'],
            [['mode' => 'transfer', 'destination_asset_id' => $source->id], '23514'],
            [['source_asset_id' => $foreignAsset->id], '23503'],
            [['mode' => 'transfer', 'destination_asset_id' => $otherCurrency->id], '23503'],
            [['target_minor' => -1], '23514'],
        ] as [$changes, $state]) {
            $this->reject(fn () => $this->insert(array_replace($base, $changes)), $state);
        }
        $this->insert($base);
        foreach ([
            ['version' => 3, 'effective_month' => '2024-03-01'],
            ['version' => 2, 'effective_month' => '2024-02-01'],
            ['version' => 2, 'effective_month' => '2024-03-01', 'currency' => 'USD', 'source_asset_id' => $otherCurrency->id],
            ['version' => 2, 'effective_month' => '2024-03-01', 'status' => 'archived', 'target_minor' => 0],
        ] as $changes) {
            $this->reject(fn () => $this->insert(array_replace($base, $changes)), '23514');
        }
        $this->assertDatabaseCount('fund_configuration_versions', 1);
        $this->assertDatabaseCount('ledger_postings', 3);
    }

    public function test_empty_table_only_rebuild_reinstates_guards_without_duplicate_function(): void
    {
        $migration = require database_path('migrations/2026_12_01_000100_create_fund_configuration_versions.php');
        self::assertSame('testing', app()->environment());
        self::assertSame('vaultflow_test', DB::selectOne('SELECT current_database() AS name')->name);
        $this->assertDatabaseCount('fund_configuration_versions', 0);
        // Model the table-only reset inside the test transaction. The function survives.
        $allocation = require database_path('migrations/2026_12_01_000200_create_fund_allocation_declarations.php');
        $this->assertDatabaseCount('fund_allocation_periods', 0);
        $this->assertDatabaseCount('fund_allocation_declarations', 0);
        // Table-only cleanup preserves both trigger functions for rebuild proof.
        DB::statement('DROP TABLE fund_allocation_declarations, fund_allocation_periods');
        DB::statement('DROP TABLE fund_configuration_versions');
        $migration->up();
        $allocation->up();
        $owner = User::factory()->create();
        $source = $this->account($owner, 'synthetic-open-rebuild');
        $base = $this->configuration($owner, $source);
        $this->reject(fn () => $this->insert(array_replace($base, ['version' => 2])), '23514');
        $this->insert($base);
        // FK refusal alone does not prove the immutable trigger. Check both
        // the incomplete relation set and the explicit dependency-complete set.
        $this->reject(fn () => DB::statement('TRUNCATE fund_configuration_versions'), '0A000');
        $this->reject(fn () => DB::statement('TRUNCATE fund_configuration_versions, fund_allocation_periods, fund_allocation_declarations'), '23514');
        $this->assertDatabaseCount('fund_configuration_versions', 1);
    }
    public function test_partial_declarations_have_one_period_and_exact_historical_identity(): void
    {
        $owner = User::factory()->create();
        $foreign = User::factory()->create();
        $source = $this->account($owner, 'synthetic-open-allocation');
        $base = $this->configuration($owner, $source);
        $this->insert($base);
        $period = ['user_id' => $owner->id, 'fund_id' => $base['fund_id'],
            'period_month' => '2024-02-01', 'configuration_version' => 1];
        $history = app(\App\Services\Accounting\FundAllocationDeclarationHistory::class);
        self::assertNull($history->summarize($owner, $base['fund_id'], '2024-02'));
        DB::table('fund_allocation_periods')->insert($period);
        self::assertSame('0', $history->summarize($owner, $base['fund_id'], '2024-02')['recorded_declaration_total_minor']);
        $this->reject(fn () => DB::table('fund_allocation_periods')->insert($period), '23505');
        $entry = ['user_id' => $owner->id, 'fund_id' => $base['fund_id'],
            'period_month' => '2024-02-01', 'operation_id' => (string) Str::uuid(), 'amount_minor' => 13];
        DB::table('fund_allocation_declarations')->insert($entry);
        DB::table('fund_allocation_declarations')->insert(array_replace($entry,
            ['operation_id' => (string) Str::uuid(), 'amount_minor' => 21]));
        $this->reject(fn () => DB::table('fund_allocation_declarations')->insert($entry), '23505');
        $result = $history->summarize($owner, $base['fund_id'], '2024-02');
        self::assertSame('34', $result['recorded_declaration_total_minor']);
        self::assertSame('2', $result['entry_count']);
        self::assertNull($result['actual_allocated_minor']);
        self::assertNull($result['available_liquidity_minor']);
        self::assertFalse($result['reservation_authority']);
        self::assertNull($history->summarize($foreign, $base['fund_id'], '2024-02'));
        self::assertNull($history->inspect($foreign, $entry['operation_id'], $base['fund_id'], '2024-02', 1, '13'));
        $receipt = $history->inspect($owner, $entry['operation_id'], $base['fund_id'], '2024-02', 1, '13');
        self::assertTrue($receipt['historical_match']);
        self::assertFalse($receipt['retry_authority']);
        try {
            $history->inspect($owner, $entry['operation_id'], $base['fund_id'], '2024-02', 1, '14');
            self::fail('Changed declaration identity accepted.');
        } catch (\Illuminate\Validation\ValidationException $error) {
            self::assertArrayHasKey('fund', $error->errors());
        }
        foreach (['fund_allocation_periods', 'fund_allocation_declarations'] as $table) {
            $this->reject(fn () => DB::table($table)->update(['recorded_at' => now()]), '23514');
            $this->reject(fn () => DB::table($table)->delete(), '23514');
        }
        $this->reject(fn () => DB::statement('TRUNCATE fund_allocation_declarations, fund_allocation_periods'), '23514');
        // Exercise the complete FK dependency set with actual dependent rows present.
        $this->reject(fn () => DB::statement('TRUNCATE fund_configuration_versions'), '0A000');
        $this->reject(fn () => DB::statement('TRUNCATE fund_configuration_versions, fund_allocation_periods, fund_allocation_declarations'), '23514');
        $this->assertDatabaseCount('fund_configuration_versions', 1);
        self::assertSame($result, $history->summarize($owner, $base['fund_id'], '2024-02'));
        self::assertSame($receipt, $history->inspect($owner, $entry['operation_id'], $base['fund_id'], '2024-02', 1, '13'));
        $this->assertDatabaseCount('fund_allocation_periods', 1);
        $this->assertDatabaseCount('fund_allocation_declarations', 2);
        $this->assertDatabaseCount('ledger_postings', 1);
        self::assertSame(293, app(LedgerJournal::class)->balance($owner, $source->id)->minor);
    }

    public function test_stale_configuration_and_archive_hold_new_declarations_without_erasing_history(): void
    {
        $owner = User::factory()->create();
        $source = $this->account($owner, 'synthetic-open-history');
        $base = $this->configuration($owner, $source);
        $this->insert($base);
        $period = ['user_id' => $owner->id, 'fund_id' => $base['fund_id'],
            'period_month' => '2024-04-01', 'configuration_version' => 1];
        DB::table('fund_allocation_periods')->insert($period);
        $entry = ['user_id' => $owner->id, 'fund_id' => $base['fund_id'],
            'period_month' => '2024-04-01', 'operation_id' => (string) Str::uuid(), 'amount_minor' => 7];
        DB::table('fund_allocation_declarations')->insert($entry);
        $next = array_replace($base, ['version' => 2, 'effective_month' => '2024-03-01', 'target_minor' => 81]);
        $this->insert($next);
        $this->reject(fn () => DB::table('fund_allocation_declarations')->insert(array_replace($entry,
            ['operation_id' => (string) Str::uuid()])), '23514');
        $this->insert(array_replace($next, ['version' => 3, 'effective_month' => '2024-05-01', 'status' => 'archived']));
        $this->reject(fn () => DB::table('fund_allocation_periods')->insert(array_replace($period,
            ['configuration_version' => 3, 'period_month' => '2024-05-01'])), '23514');
        $history = app(\App\Services\Accounting\FundAllocationDeclarationHistory::class);
        self::assertSame('7', $history->summarize($owner, $base['fund_id'], '2024-04')['recorded_declaration_total_minor']);
        self::assertTrue($history->inspect($owner, $entry['operation_id'], $base['fund_id'], '2024-04', 1, '7')['historical_match']);
        $this->assertDatabaseCount('fund_allocation_declarations', 1);
        $this->assertDatabaseCount('ledger_postings', 1);
    }

}
