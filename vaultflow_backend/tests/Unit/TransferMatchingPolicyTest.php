<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\TransferLeg;
use App\Enums\ReconciliationStatus;
use App\Services\FinancialPlanning\StatementReconciliationService;
use App\Services\Reconciliation\TransferMatchingPolicy;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class TransferMatchingPolicyTest extends TestCase
{
    private function leg(string $id, string $account, int $amount, string $date = '2040-02-28',
        string $currency = 'EUR', int $scale = 2, int $owner = 1, bool $eligible = true): TransferLeg
    {
        return new TransferLeg($owner, $id, $account, $date, new MinorAmount($amount, $currency, $scale), $eligible);
    }

    public function test_exact_reciprocal_pair_and_configured_calendar_window(): void
    {
        $legs = [$this->leg('a', 'bank', -1234), $this->leg('b', 'broker', 1234, '2040-03-02')];
        $decision = (new TransferMatchingPolicy())->evaluate(1, $legs);
        self::assertSame(ReconciliationStatus::Reconciled, $decision['a']->status);
        self::assertSame('b', $decision['a']->matchedId);
        self::assertSame('a', $decision['b']->matchedId);
        self::assertSame(0, $decision['a']->residualMinor);
        self::assertSame(ReconciliationStatus::Unreconciled, (new TransferMatchingPolicy(2))->evaluate(1, $legs)['a']->status);
    }

    public function test_residual_requires_review_and_exact_candidate_does_not_win_ambiguity(): void
    {
        $a = $this->leg('a', 'bank', -1234);
        $b = $this->leg('b', 'broker', 1233);
        $c = $this->leg('c', 'third', 1234);
        $policy = new TransferMatchingPolicy();
        $result = $policy->evaluate(1, [$a, $b]);
        self::assertSame(ReconciliationStatus::RequiresReview, $result['a']->status);
        self::assertSame(-1, $result['a']->residualMinor);
        self::assertNull($result['a']->matchedId);
        $result = $policy->evaluate(1, [$c, $b, $a]);
        foreach ($result as $decision) {
            self::assertSame(ReconciliationStatus::Ambiguous, $decision->status);
            self::assertNull($decision->matchedId);
        }
        self::assertEquals($result, $policy->evaluate(1, [$a, $c, $b]));
    }

    public function test_currency_scale_account_eligibility_and_two_minor_difference_exclude_candidates(): void
    {
        $result = (new TransferMatchingPolicy())->evaluate(1, [
            $this->leg('a', 'bank', -1234),
            $this->leg('same-account', 'bank', 1234),
            $this->leg('different-currency', 'other', 1234, currency: 'USD'),
            $this->leg('different-scale', 'other', 1234, scale: 3),
            $this->leg('ineligible', 'other', 1234, eligible: false),
            $this->leg('too-different', 'other', 1236),
        ]);
        self::assertSame(ReconciliationStatus::Unreconciled, $result['a']->status);
        self::assertSame([], $result['a']->candidateIds);
    }

    public function test_foreign_owner_is_rejected_even_with_compatible_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new TransferMatchingPolicy())->evaluate(1, [$this->leg('a', 'bank', -1234), $this->leg('b', 'other', 1234, owner: 2)]);
    }

    public function test_legacy_calculator_uses_policy_and_does_not_sum_mixed_currencies(): void
    {
        $result = (new StatementReconciliationService())->reconcile([
            ['id' => 'a', 'account_id' => 'bank', 'booked_on' => '2040-02-28', 'amount_cents' => -1234, 'currency' => 'EUR'],
            ['id' => 'b', 'account_id' => 'other', 'booked_on' => '2040-02-28', 'amount_cents' => 1235, 'currency' => 'EUR'],
            ['id' => 'c', 'account_id' => 'other', 'booked_on' => '2040-02-28', 'amount_cents' => 70, 'currency' => 'USD'],
        ], ['bank', 'other']);
        self::assertSame('requires_review', $result['transactions'][0]['classification']);
        self::assertSame(2, $result['summary']['unreviewed_transfer_entries']);
        self::assertNull($result['summary']['external_income_cents']);
        self::assertSame(70, $result['summary']['by_currency']['USD']['external_income_cents']);
        self::assertSame(0, $result['summary']['by_currency']['EUR']['external_expenses_cents']);
    }
}
