<?php

namespace Tests\Unit;

use App\Services\FinancialPlanning\BondOpportunityScreenService;
use PHPUnit\Framework\TestCase;

final class BondOpportunityScreenServiceTest extends TestCase
{
    private function sample(): array
    {
        // Independently fabricated identifiers and rates; not real securities.
        return [
            'isin' => 'XS0000000000',
            'currency' => 'EUR',
            'observed_on' => '2026-06-10',
            'maturity_date' => '2029-06-10',
            'net_ytm_bps' => 320,
            'cashflows_verified' => true,
            'issuer_risk_accepted' => true,
            'can_hold_to_maturity' => true,
        ];
    }

    public function test_screens_fresh_verified_quote_within_goal_horizon(): void
    {
        $r = (new BondOpportunityScreenService())->screen(
            '2026-06-11', '2030-12-31', 180, [$this->sample()]
        );
        self::assertTrue($r[0]['eligible_for_further_analysis']);
        self::assertSame(140, $r[0]['annual_net_yield_spread_bps']);
        self::assertTrue($r[0]['not_a_purchase_signal']);
    }

    public function test_never_labels_long_maturity_as_suitable_for_short_goal(): void
    {
        $q = [...$this->sample(), 'maturity_date' => '2056-06-10'];
        $r = (new BondOpportunityScreenService())->screen('2026-06-11', '2030-12-31', 180, [$q]);
        self::assertFalse($r[0]['eligible_for_further_analysis']);
        self::assertContains('maturity_after_goal', $r[0]['reasons']);
    }

    public function test_stale_and_unverified_quotes_are_blocked(): void
    {
        $q = [...$this->sample(), 'cashflows_verified' => false];
        $r = (new BondOpportunityScreenService())->screen('2026-06-20', '2030-12-31', 180, [$q]);
        self::assertContains('stale_quote', $r[0]['reasons']);
        self::assertContains('yield_not_independently_verified', $r[0]['reasons']);
    }

    public function test_a_better_cash_yield_does_not_create_false_opportunity(): void
    {
        $r = (new BondOpportunityScreenService())->screen('2026-06-11', '2030-12-31', 350, [$this->sample()]);
        self::assertContains('no_positive_net_yield_spread', $r[0]['reasons']);
    }
}
