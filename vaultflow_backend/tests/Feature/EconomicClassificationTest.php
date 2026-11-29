<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Data\Accounting\ManualLedgerCommand;
use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use App\Enums\LedgerOperation;
use App\Models\Asset;
use App\Models\User;
use App\Services\Accounting\AccountingPeriodService;
use App\Services\Accounting\CashFlowClassificationService;
use App\Services\Accounting\EconomicClassificationRegistry;
use App\Services\Accounting\LedgerJournal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class EconomicClassificationTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        $owner = User::factory()->create();
        $asset = Asset::create(['user_id' => $owner->id, 'name' => 'Synthetic classification account', 'type' => 'LIQUIDITY']);
        $ledger = app(LedgerJournal::class);
        $opening = $ledger->post($owner, new ManualLedgerCommand('open', LedgerOperation::Opening,
            $asset->id, new MinorAmount(163, 'EUR', 2), '2024-10-01'));
        $deposit = $ledger->post($owner, new ManualLedgerCommand('deposit', LedgerOperation::Deposit,
            $asset->id, new MinorAmount(47, 'EUR', 2), '2024-10-03'));
        $withdrawal = $ledger->post($owner, new ManualLedgerCommand('withdrawal', LedgerOperation::Withdrawal,
            $asset->id, new MinorAmount(29, 'EUR', 2), '2024-10-04'));

        return [$owner, $asset, $deposit->postingId, $withdrawal->postingId, $opening->postingId];
    }

    private function reject(callable $fn): void
    {
        try {
            $fn();
            self::fail('Invalid classification accepted.');
        } catch (ValidationException) {
            self::assertTrue(true);
        }
    }

    public function test_ai_draft_requires_acceptance_and_manual_override_has_precedence(): void
    {
        [$owner, $asset, $deposit, $expense] = $this->fixture();
        $r = app(EconomicClassificationRegistry::class);
        $draft = $r->draft($owner, $deposit, 0, 'draft', 'income', 'Synthetic suggestion');
        self::assertNull($r->current($owner, $deposit)['accepted']);
        $accept = $r->acceptDraft($owner, $deposit, 1, 'accept', $draft['id'], 'Synthetic acceptance');
        self::assertSame('accepted_ai', $r->current($owner, $deposit)['accepted']['decision_kind']);
        self::assertTrue($r->acceptDraft($owner, $deposit, 1, 'accept', $draft['id'], 'Synthetic acceptance')['replayed']);
        self::assertSame($draft['id'], $accept['proposal_id']);
        $r->manual($owner, $deposit, 2, 'manual', 'unclassified', 'Synthetic override');
        $later = $r->draft($owner, $deposit, 3, 'later', 'income', 'Synthetic suggestion');
        self::assertSame('unclassified', $r->current($owner, $deposit)['accepted']['economic_kind']);
        self::assertSame($later['id'], $r->current($owner, $deposit)['pending_draft']['id']);
        $this->reject(fn () => $r->acceptDraft($owner, $deposit, 4, 'blocked', $later['id'], 'Synthetic acceptance'));
        $r->manual($owner, $deposit, 4, 'final', 'income', 'Synthetic declaration');
        $r->manual($owner, $expense, 0, 'expense', 'expense', 'Synthetic declaration');
        $flow = app(CashFlowClassificationService::class)->forAccount($owner, $asset->id, new DateRange('2024-10-01', '2024-10-31'));
        self::assertSame('47', $flow['denominations'][0]['buckets']['accepted_manual_cash_income']['net_minor']);
        self::assertSame('-29', $flow['denominations'][0]['buckets']['accepted_manual_cash_expense']['net_minor']);
        self::assertNull($flow['complete_external_totals']);
        $this->assertDatabaseCount('ledger_classification_revisions', 6);
        self::assertSame(181, app(LedgerJournal::class)->balance($owner, $asset->id)->minor);
    }

    public function test_stale_revision_changed_digest_and_wrong_direction_rejected(): void
    {
        [$owner, , $deposit, $expense, $opening] = $this->fixture();
        $r = app(EconomicClassificationRegistry::class);
        $first = $r->manual($owner, $deposit, 0, 'manual', 'income', 'Synthetic declaration');
        self::assertTrue($r->manual($owner, $deposit, 0, 'manual', 'income', 'Synthetic declaration')['replayed']);
        foreach ([
            fn () => $r->manual($owner, $deposit, 0, 'other', 'income', 'Synthetic stale'),
            fn () => $r->manual($owner, $deposit, 0, 'manual', 'income', 'Changed reason'),
            fn () => $r->manual($owner, $expense, 0, 'wrong', 'income', 'Synthetic direction'),
            fn () => $r->manual($owner, $opening, 0, 'opening', 'income', 'Synthetic invalid'),
        ] as $invalid) {
            $this->reject($invalid);
        }
        self::assertSame($first['id'], $r->current($owner, $deposit)['accepted']['id']);
        $this->assertDatabaseCount('ledger_classification_revisions', 1);
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $r->manual(User::factory()->create(), $deposit, 0, 'foreign', 'income', 'Synthetic foreign');
    }

    public function test_closed_period_and_reversal_preserve_classification_history(): void
    {
        [$owner, $asset, $deposit, $expense] = $this->fixture();
        $r = app(EconomicClassificationRegistry::class);
        $first = $r->manual($owner, $deposit, 0, 'manual', 'income', 'Synthetic declaration');
        app(AccountingPeriodService::class)->closeJournalMonth($owner, $asset->id, '2024-10', 'close', 'Synthetic closure');
        $this->reject(fn () => $r->manual($owner, $expense, 0, 'closed', 'expense', 'Synthetic late decision'));
        app(LedgerJournal::class)->reverse($owner, $deposit, 'reverse', '2024-11-01', 'Synthetic adjustment');
        $this->reject(fn () => $r->manual($owner, $deposit, 1, 'corrected', 'unclassified', 'Synthetic late decision'));
        self::assertFalse($r->current($owner, $deposit)['active']);
        self::assertSame($first['id'], $r->current($owner, $deposit)['accepted']['id']);
        $flow = app(CashFlowClassificationService::class)->forAccount($owner, $asset->id, new DateRange('2024-10-01', '2024-10-31'));
        self::assertArrayNotHasKey('accepted_manual_cash_income', $flow['denominations'][0]['buckets']);
        self::assertSame('47', $flow['denominations'][0]['buckets']['review_required_posted']['net_minor']);
        $this->assertDatabaseCount('ledger_classification_revisions', 1);
    }

    public function test_database_rejects_mutation_and_forged_ai_acceptance(): void
    {
        [$owner, , $deposit] = $this->fixture();
        $r = app(EconomicClassificationRegistry::class);
        $first = $r->manual($owner, $deposit, 0, 'manual', 'income', 'Synthetic declaration');
        $draft = $r->draft($owner, $deposit, 1, 'draft', 'income', 'Synthetic draft');
        $row = (array) DB::table('ledger_classification_revisions')->where('id', $draft['id'])->first();
        $row['id'] = (string) \Illuminate\Support\Str::uuid();
        $row['operation_key'] = 'forged';
        $row['version'] = 3;
        $row['decision_kind'] = 'accepted_ai';
        $row['proposal_id'] = $draft['id'];
        foreach ([
            fn () => DB::table('ledger_classification_revisions')->where('id', $first['id'])->delete(),
            fn () => DB::table('ledger_classification_revisions')->where('id', $first['id'])->update(['economic_kind' => 'unclassified']),
            fn () => DB::table('ledger_classification_revisions')->insert($row),
        ] as $invalid) {
            try {
                DB::transaction($invalid);
                self::fail('SQL mutation accepted.');
            } catch (\Illuminate\Database\QueryException $error) {
                self::assertSame('23514', $error->errorInfo[0]);
            }
        }
        $this->assertDatabaseCount('ledger_classification_revisions', 2);
    }
}
