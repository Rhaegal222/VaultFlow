<?php

namespace Tests\Unit;

use App\Services\FinancialPlanning\StatementReconciliationService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class StatementReconciliationServiceTest extends TestCase
{
    private StatementReconciliationService $service;

    protected function setUp(): void
    {
        $this->service = new StatementReconciliationService();
    }

    private function row(string $id, string $account, string $date, int $amount, string $kind = 'unclassified'): array
    {
        return [
            'id' => $id, 'account_id' => $account, 'booked_on' => $date,
            'amount_cents' => $amount, 'currency' => 'EUR', 'kind' => $kind,
        ];
    }

    public function test_internal_transfer_is_excluded_from_income_and_expenses(): void
    {
        $result = $this->service->reconcile([
            $this->row('salary', 'bank', '2026-10-01', 143500),
            $this->row('transfer-out', 'bank', '2026-10-02', -100000),
            $this->row('transfer-in', 'broker', '2026-10-03', 100000),
            $this->row('food', 'broker', '2026-10-04', -2500),
        ], ['bank', 'broker']);
        self::assertSame(143500, $result['summary']['external_income_cents']);
        self::assertSame(2500, $result['summary']['external_expenses_cents']);
        self::assertSame(2, $result['summary']['matched_transfer_entries']);
        self::assertSame('internal_transfer', $result['transactions'][1]['classification']);
        self::assertSame('transfer-in', $result['transactions'][1]['matched_transfer_id']);
    }

    public function test_ambiguous_transfer_is_not_auto_matched(): void
    {
        $result = $this->service->reconcile([
            $this->row('a', 'bank', '2026-10-01', -5000),
            $this->row('b', 'broker', '2026-10-02', 5000),
            $this->row('c', 'broker', '2026-10-02', 5000),
        ], ['bank', 'broker']);
        self::assertSame(0, $result['summary']['matched_transfer_entries']);
    }

    public function test_third_party_loan_is_not_a_consumption_expense(): void
    {
        $result = $this->service->reconcile([
            $this->row('loan', 'bank', '2026-10-01', -30000, 'loan_to_third_party'),
            $this->row('pay', 'bank', '2026-10-02', -1000),
        ], ['bank']);
        self::assertSame(1000, $result['summary']['external_expenses_cents']);
        self::assertSame(1, $result['summary']['unreviewed_special_entries']);
    }

    public function test_rejects_unknown_account(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->reconcile([$this->row('x', 'unknown', '2026-10-01', 100)], ['bank']);
    }

    public function test_rejects_duplicate_transaction_ids_per_account(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->service->reconcile([
            $this->row('same', 'bank', '2026-10-01', 100),
            $this->row('same', 'bank', '2026-10-02', 100),
        ], ['bank']);
    }

    public function test_explicit_simulation_window_and_unmatched_declared_transfer(): void
    {
        $rows = [
            $this->row('debit', 'bank', '2052-01-01', -1700, 'transfer'),
            $this->row('credit', 'broker', '2052-01-06', 1700, 'transfer'),
        ];
        $default = $this->service->reconcile($rows, ['bank', 'broker']);
        self::assertSame(2, $default['summary']['unreviewed_transfer_entries']);
        self::assertSame(0, $default['summary']['external_expenses_cents']);
        self::assertSame(0, $default['summary']['external_income_cents']);
        self::assertFalse($default['summary']['coverage_known']);
        $preview = (new StatementReconciliationService(new \App\Services\Reconciliation\TransferMatchingPolicy(5)))
            ->reconcile($rows, ['bank', 'broker']);
        self::assertSame(2, $preview['summary']['matched_transfer_entries']);
        self::assertSame(5, $preview['transfer_policy']['window_days']);
        self::assertSame('caller_scoped_simulation', $preview['basis']);
        self::assertFalse($preview['posting_authority']);
    }

}
