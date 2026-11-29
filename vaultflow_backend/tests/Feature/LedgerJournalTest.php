<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\LedgerJournal;
use DateTimeImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use OverflowException;
use Tests\TestCase;

final class LedgerJournalTest extends TestCase
{
    use RefreshDatabase;

    private function asset(User $owner): Asset
    {
        return Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic account', 'type' => 'LIQUIDITY', 'balance' => '77.31']);
    }

    private function command(string $key, LedgerOperation $kind, Asset $asset, int $minor, string $date = '2025-02-01', ?Asset $counter = null, ?int $expected = null, string $currency = 'EUR', int $scale = 2): ManualLedgerCommand
    {
        return new ManualLedgerCommand($key, $kind, $asset->id, new MinorAmount($minor, $currency, $scale), $date, $counter?->id, $expected);
    }

    public function test_explicit_opening_exact_transfer_set_and_historical_projection(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        self::assertNull($journal->balance($owner, $a->id));
        $journal->post($owner, $this->command('open-a', LedgerOperation::Opening, $a, 381));
        $journal->post($owner, $this->command('open-b', LedgerOperation::Opening, $b, 0));
        self::assertSame(0, $journal->balance($owner, $b->id)->minor);
        $journal->post($owner, $this->command('deposit', LedgerOperation::Deposit, $a, 27));
        $journal->post($owner, $this->command('withdraw', LedgerOperation::Withdrawal, $a, 13));
        $transfer = $journal->post($owner, $this->command('transfer', LedgerOperation::Transfer, $a, 119, '2025-02-02', $b));
        self::assertSame(395, $journal->balance($owner, $a->id)->minor + $journal->balance($owner, $b->id)->minor);
        self::assertSame(276, $journal->balance($owner, $a->id)->minor);
        self::assertSame(119, $journal->balance($owner, $b->id)->minor);
        self::assertSame(395, $journal->balance($owner, $a->id, '2025-02-01')->minor);
        self::assertNull($journal->balance($owner, $a->id, '2025-01-31'));
        self::assertNull($journal->balance($owner, $a->id, null, new DateTimeImmutable('2000-01-01T00:00:00Z')));
        self::assertSame(2, DB::table('ledger_entries')->where('posting_id', $transfer->postingId)->count());
        $journal->post($owner, $this->command('set', LedgerOperation::Set, $a, 125, '2025-02-03', null, 276));
        self::assertSame(125, $journal->balance($owner, $a->id)->minor);
        self::assertSame('77.31', $a->fresh()->balance);
    }

    public function test_idempotent_replay_and_changed_payload_conflict(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $command = $this->command('open', LedgerOperation::Opening, $asset, 31);
        $first = $journal->post($owner, $command);
        $again = $journal->post($owner, $command);
        self::assertFalse($first->replayed);
        self::assertTrue($again->replayed);
        self::assertSame($first->postingId, $again->postingId);
        try {
            $journal->post($owner, $this->command('open', LedgerOperation::Opening, $asset, 32));
            self::fail('Expected replay conflict.');
        } catch (ValidationException) {
            self::assertSame(1, DB::table('ledger_postings')->count());
        }
    }

    public function test_foreign_account_and_cross_currency_transfer_are_rejected(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($other);
        $c = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, $this->command('open-a', LedgerOperation::Opening, $a, 71));
        $journal->post($other, $this->command('open-b', LedgerOperation::Opening, $b, 0));
        $journal->post($owner, $this->command('open-c', LedgerOperation::Opening, $c, 0, currency: 'JPY', scale: 0));
        foreach ([$b, $c] as $counter) {
            try {
                $journal->post($owner, $this->command('transfer', LedgerOperation::Transfer, $a, 12, counter: $counter));
                self::fail('Expected rejected transfer.');
            } catch (ValidationException) {
                self::assertSame(71, $journal->balance($owner, $a->id)->minor);
            }
        }
        self::assertSame(3, DB::table('ledger_postings')->count());
    }

    public function test_overflow_rolls_back_both_legs_and_stale_set_fails(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $journal->post($owner, $this->command('open-a', LedgerOperation::Opening, $a, 10));
        $journal->post($owner, $this->command('open-b', LedgerOperation::Opening, $b, PHP_INT_MAX));
        try {
            $journal->post($owner, $this->command('transfer', LedgerOperation::Transfer, $a, 1, counter: $b));
            self::fail('Expected overflow.');
        } catch (OverflowException) {
            self::assertSame(10, $journal->balance($owner, $a->id)->minor);
            self::assertSame(PHP_INT_MAX, $journal->balance($owner, $b->id)->minor);
            self::assertSame(2, DB::table('ledger_postings')->count());
        }
        $this->expectException(ValidationException::class);
        $journal->post($owner, $this->command('set', LedgerOperation::Set, $a, 2, expected: 9));
    }

    public function test_outer_transaction_rollback_removes_opening_and_account(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        try {
            DB::transaction(function () use ($owner, $asset, $journal): void {
                $journal->post($owner, $this->command('open', LedgerOperation::Opening, $asset, 31));
                throw new \RuntimeException('Synthetic rollback.');
            });
        } catch (\RuntimeException $error) {
            self::assertSame('Synthetic rollback.', $error->getMessage());
        }
        self::assertNull($journal->balance($owner, $asset->id));
        self::assertSame(0, DB::table('ledger_accounts')->count());
        self::assertSame(0, DB::table('ledger_postings')->count());
    }

    public function test_database_rejects_mutation_and_unbalanced_transfer(): void
    {
        $owner = User::factory()->create();
        $a = $this->asset($owner);
        $b = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        $first = $journal->post($owner, $this->command('open-a', LedgerOperation::Opening, $a, 31));
        $journal->post($owner, $this->command('open-b', LedgerOperation::Opening, $b, 0));
        $transfer = $journal->post($owner, $this->command('transfer', LedgerOperation::Transfer, $a, 9, counter: $b));
        foreach ([
            fn () => DB::table('ledger_postings')->where('id', $first->postingId)->update(['delta_minor' => 33]),
            fn () => DB::table('ledger_postings')->where('id', $first->postingId)->delete(),
            function () use ($transfer): void {
                $row = (array) DB::table('ledger_postings')->where('id', $transfer->postingId)->first();
                $row['id'] = (string) \Illuminate\Support\Str::uuid();
                $row['operation_key'] = 'unbalanced';
                $row['counter_delta_minor'] = 8;
                DB::table('ledger_postings')->insert($row);
            },
        ] as $attempt) {
            try {
                DB::transaction($attempt);
                self::fail('Expected database constraint rejection.');
            } catch (QueryException $error) {
                self::assertSame('23514', $error->errorInfo[0]);
            }
        }
        self::assertSame(22, $journal->balance($owner, $a->id)->minor);
        self::assertSame(9, $journal->balance($owner, $b->id)->minor);
    }

    public function test_backdated_and_unopened_postings_are_rejected(): void
    {
        $owner = User::factory()->create();
        $asset = $this->asset($owner);
        $journal = app(LedgerJournal::class);
        try {
            $journal->post($owner, $this->command('unopened', LedgerOperation::Deposit, $asset, 8));
            self::fail('Expected explicit opening requirement.');
        } catch (ValidationException) {
            self::assertNull($journal->balance($owner, $asset->id));
        }
        $journal->post($owner, $this->command('open', LedgerOperation::Opening, $asset, 31));
        $this->expectException(ValidationException::class);
        $journal->post($owner, $this->command('backdated', LedgerOperation::Deposit, $asset, 8, '2025-01-31'));
    }
}
