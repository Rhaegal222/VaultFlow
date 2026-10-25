<?php

namespace Tests\Unit;

use App\Trading\Domain\Risk\DecisionDisciplineGate;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class DecisionDisciplineGateTest extends TestCase
{
    private function base(): array
    {
        // Completely synthetic positions, not a real user's financial data.
        return ['proposed_amount_cents'=>90000,'planned_amount_cents'=>90000,
            'portfolio_value_cents'=>6000000,'position_value_after_cents'=>300000,
            'proposed_on'=>'2026-02-01',
            'investment_thesis_documented'=>true,
            'risk_research_completed'=>true,
            'near_recent_high'=>false,'social_hype_trigger'=>false];
    }

    private function policy(): array
    {
        return ['max_position_bps'=>1000,'unplanned_trade_cooling_days'=>2];
    }

    public function test_near_high_alone_does_not_block_documented_strategy(): void
    {
        $result=(new DecisionDisciplineGate())->assess(
            [...$this->base(),'near_recent_high'=>true], $this->policy(), '2026-02-02');
        self::assertSame('ready_for_approval_review',$result['status']);
        self::assertContains('near_recent_high_not_necessarily_overvalued',$result['warnings']);
        self::assertFalse($result['order_submitted']);
    }

    public function test_unplanned_hyped_order_requires_cooling_off(): void
    {
        $result=(new DecisionDisciplineGate())->assess(
            [...$this->base(),'proposed_amount_cents'=>190000,
                'social_hype_trigger'=>true],$this->policy(),'2026-02-02');
        self::assertSame('blocked',$result['status']);
        self::assertContains('cooling_off_required',$result['blocking_reasons']);
        self::assertContains('social_hype_influence',$result['warnings']);
    }

    public function test_elapsed_cooling_off_requires_other_checks_still(): void
    {
        $result=(new DecisionDisciplineGate())->assess(
            [...$this->base(),'proposed_amount_cents'=>190000,
                'investment_thesis_documented'=>false],$this->policy(),'2026-02-06');
        self::assertNotContains('cooling_off_required',$result['blocking_reasons']);
        self::assertContains('document_thesis_first',$result['blocking_reasons']);
    }

    public function test_concentration_policy_blocks_trade(): void
    {
        $result=(new DecisionDisciplineGate())->assess(
            [...$this->base(),'position_value_after_cents'=>1500000],
            $this->policy(),'2026-02-03');
        self::assertContains('position_concentration_limit',$result['blocking_reasons']);
    }

    public function test_invalid_policy_fails_closed(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new DecisionDisciplineGate())->assess(
            $this->base(),['max_position_bps'=>12000,'unplanned_trade_cooling_days'=>2],'2026-02-02');
    }
}
