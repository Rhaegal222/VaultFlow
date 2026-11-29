<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\AccountingPeriodService;
use App\Services\Accounting\LedgerJournal;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class AccountingPeriodTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic period account', 'type' => 'LIQUIDITY']);
    }

    private function cmd(Asset $asset, string $key, LedgerOperation $kind, int $minor, string $date, ?Asset $counter = null): ManualLedgerCommand
    {
        return new ManualLedgerCommand($key, $kind, $asset->id, new MinorAmount($minor, 'EUR', 2), $date, $counter?->id);
    }

    public function test_december_carry_into_january_and_immutable_late_adjustment(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $ledger = app(LedgerJournal::class);
        $period = app(AccountingPeriodService::class);
        $ledger->post($owner, $this->cmd($asset, 'open', LedgerOperation::Opening, 43, '2023-12-01'));
        $deposit = $this->cmd($asset, 'deposit', LedgerOperation::Deposit, 19, '2023-12-31');
        $posted = $ledger->post($owner, $deposit);
        $dec = $period->closeJournalMonth($owner, $asset->id, '2023-12', 'close-dec', 'Synthetic journal closure');
        self::assertSame(43, $dec['opening_minor']);
        self::assertSame(62, $dec['closing_minor']);
        self::assertSame(1, $dec['entry_count']);
        self::assertFalse($dec['verified']);
        self::assertSame('unknown', $dec['coverage']);
        self::assertTrue($ledger->post($owner, $deposit)->replayed);
        self::assertTrue($period->closeJournalMonth($owner, $asset->id, '2023-12', 'close-dec', 'Synthetic journal closure')['replayed']);
        try {
            $ledger->reverse($owner, $posted->postingId, 'closed-reversal', '2023-12-31', 'Synthetic adjustment');
            self::fail('Closed reversal accepted.');
        } catch (ValidationException) {
            self::assertSame(62, $ledger->balance($owner, $asset->id)->minor);
        }
        $reversal = $ledger->reverse($owner, $posted->postingId, 'open-reversal', '2024-01-02', 'Synthetic adjustment');
        $jan = $period->closeJournalMonth($owner, $asset->id, '2024-01', 'close-jan', 'Synthetic journal closure');
        self::assertSame(62, $jan['opening_minor']);
        self::assertSame(43, $jan['closing_minor']);
        $this->assertDatabaseHas('ledger_postings', ['id' => $reversal->postingId, 'effective_on' => '2023-12-31', 'booked_on' => '2024-01-02']);
        self::assertSame($dec, $period->snapshot($owner, $asset->id, '2023-12'));
    }

    public function test_missing_opening_and_skipped_month_fail_and_zero_is_not_unknown(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $ledger = app(LedgerJournal::class);
        $period = app(AccountingPeriodService::class);
        self::assertNull($period->snapshot($owner, $asset->id, '2024-01'));
        try {
            $period->closeJournalMonth($owner, $asset->id, '2024-01', 'unknown', 'Synthetic closure');
            self::fail('Missing opening accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('ledger_period_closures', 0);
        }
        $ledger->post($owner, $this->cmd($asset, 'open', LedgerOperation::Opening, 0, '2024-01-01'));
        $jan = $period->closeJournalMonth($owner, $asset->id, '2024-01', 'close-jan', 'Synthetic closure');
        self::assertSame(0, $jan['closing_minor']);
        try {
            $period->closeJournalMonth($owner, $asset->id, '2024-03', 'skip', 'Synthetic closure');
            self::fail('Skipped month accepted.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('ledger_period_closures', 1);
        }
        $feb = $period->closeJournalMonth($owner, $asset->id, '2024-02', 'close-feb', 'Synthetic closure');
        self::assertSame(0, $feb['opening_minor']);
        self::assertSame(0, $feb['entry_count']);
        $this->expectException(ModelNotFoundException::class);
        $period->snapshot(User::factory()->create(), $asset->id, '2024-02');
    }

    public function test_closed_counter_account_blocks_entire_transfer_and_sql_mutation(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $ledger = app(LedgerJournal::class);
        $period = app(AccountingPeriodService::class);
        $ledger->post($owner, $this->cmd($a, 'open-a', LedgerOperation::Opening, 83, '2024-01-01'));
        $ledger->post($owner, $this->cmd($b, 'open-b', LedgerOperation::Opening, 11, '2024-01-01'));
        $closed = $period->closeJournalMonth($owner, $b->id, '2024-01', 'close', 'Synthetic closure');
        try {
            $ledger->post($owner, $this->cmd($a, 'transfer', LedgerOperation::Transfer, 7, '2024-01-02', $b));
            self::fail('Closed counter account accepted.');
        } catch (ValidationException) {
            self::assertSame(83, $ledger->balance($owner, $a->id)->minor);
            self::assertSame(11, $ledger->balance($owner, $b->id)->minor);
        }
        $row = (array) DB::table('ledger_postings')->where('asset_id', $b->id)->first();
        $row['id'] = (string) \Illuminate\Support\Str::uuid();
        $row['kind'] = 'deposit';
        $row['operation_key'] = 'forged';
        foreach ([
            fn () => DB::table('ledger_period_closures')->where('id', $closed['id'])->update(['closing_minor' => 19]),
            fn () => DB::table('ledger_period_closures')->where('id', $closed['id'])->delete(),
            fn () => DB::table('ledger_postings')->insert($row),
        ] as $invalid) {
            try {
                DB::transaction($invalid);
                self::fail('Direct mutation accepted.');
            } catch (QueryException $error) {
                self::assertSame('23514', $error->errorInfo[0]);
            }
        }
        $this->assertDatabaseCount('ledger_postings', 2);
    }

    public function test_closure_digest_conflict_and_partial_opening_are_rejected(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $other = $this->asset($owner);
        $ledger = app(LedgerJournal::class);
        $period = app(AccountingPeriodService::class);
        $ledger->post($owner, $this->cmd($asset, 'open-a', LedgerOperation::Opening, 31, '2024-02-01'));
        $ledger->post($owner, $this->cmd($other, 'open-b', LedgerOperation::Opening, 31, '2024-02-02'));
        $period->closeJournalMonth($owner, $asset->id, '2024-02', 'close', 'Synthetic closure');
        foreach ([
            fn () => $period->closeJournalMonth($owner, $asset->id, '2024-02', 'close', 'Changed reason'),
            fn () => $period->closeJournalMonth($owner, $other->id, '2024-02', 'partial', 'Synthetic closure'),
            fn () => $period->closeJournalMonth($owner, $asset->id, '2099-01', 'future', 'Synthetic closure'),
        ] as $invalid) {
            try {
                $invalid();
                self::fail('Invalid closure accepted.');
            } catch (ValidationException) {
                $this->assertDatabaseCount('ledger_period_closures', 1);
            }
        }
    }
}
