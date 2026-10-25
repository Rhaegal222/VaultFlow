<?php

namespace Tests\Unit;

use App\Services\FinancialPlanning\MarketData\OpportunityQualificationService;
use PHPUnit\Framework\TestCase;

final class OpportunityQualificationServiceTest extends TestCase
{
    private function candidate(): array
    {
        return [
            'id' => 'synthetic-offer-a', 'asset_class' => 'deposit', 'risk_level' => 1,
            'required_capital_cents' => 100000, 'estimated_net_benefit_cents' => 10000,
            'source_url' => 'https://example.org/offer',
            'observed_on' => '2026-04-10', 'expires_on' => '2026-04-30',
            'max_age_days' => 2, 'evidence_verified' => true, 'execution_available' => true,
        ];
    }

    private function policy(): array
    {
        return ['max_risk_level' => 2, 'deployable_capital_cents' => 200000,
            'allowed_asset_classes' => ['deposit']];
    }

    public function test_current_offer_can_be_reviewed_without_a_savings_goal(): void
    {
        $r = (new OpportunityQualificationService())->qualify('2026-04-11', [$this->candidate()], $this->policy());
        self::assertSame('actionable_for_review', $r[0]['status']);
        self::assertTrue($r[0]['requires_explicit_execution_authorization']);
    }

    public function test_incompatible_risk_or_capital_blocks_opportunity(): void
    {
        $r = (new OpportunityQualificationService())->qualify('2026-04-11', [
            [...$this->candidate(), 'risk_level' => 4, 'required_capital_cents' => 300000]
        ], $this->policy());
        self::assertContains('risk_exceeds_policy', $r[0]['reasons']);
        self::assertContains('insufficient_deployable_capital', $r[0]['reasons']);
    }

    public function test_expired_or_stale_offer_never_triggers_an_action(): void
    {
        $r = (new OpportunityQualificationService())->qualify('2026-05-02',
            [$this->candidate()], $this->policy());
        self::assertSame('blocked', $r[0]['status']);
        self::assertContains('expired', $r[0]['reasons']);
        self::assertContains('stale_evidence', $r[0]['reasons']);
    }

    public function test_unverified_quote_is_not_executable(): void
    {
        $r = (new OpportunityQualificationService())->qualify('2026-04-11', [
            [...$this->candidate(), 'evidence_verified' => false]
        ], $this->policy());
        self::assertSame('blocked', $r[0]['status']);
    }
}
