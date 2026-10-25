<?php

namespace App\Trading\Domain\Risk;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Pure pre-approval decision-discipline guard. Market highs are warnings, not
 * evidence that an asset is overvalued. Does not place or approve orders.
 */
final class DecisionDisciplineGate
{
    public function assess(array $proposal, array $policy, string $asOf): array
    {
        $now = $this->date($asOf);
        foreach (['proposed_amount_cents', 'planned_amount_cents',
                  'portfolio_value_cents', 'position_value_after_cents'] as $field) {
            if (!isset($proposal[$field]) || !is_int($proposal[$field]) || $proposal[$field] < 0) {
                throw new InvalidArgumentException("Invalid {$field}");
            }
        }
        $limit = $policy['max_position_bps'] ?? null;
        $coolingDays = $policy['unplanned_trade_cooling_days'] ?? null;
        if (!is_int($limit) || $limit < 0 || $limit > 10000 ||
            !is_int($coolingDays) || $coolingDays < 0 || $coolingDays > 30) {
            throw new InvalidArgumentException('Invalid decision policy');
        }
        $warnings = [];
        $blocks = [];
        $isUnplanned = $proposal['proposed_amount_cents'] > $proposal['planned_amount_cents'];
        if ($isUnplanned) {
            $warnings[] = 'unplanned_position_increase';
            if ($coolingDays > 0) {
                $createdAt = $this->date($proposal['proposed_on'] ?? '');
                $elapsed = (int) $createdAt->diff($now)->format('%r%a');
                if ($elapsed < $coolingDays) $blocks[] = 'cooling_off_required';
            }
        }
        if (($proposal['investment_thesis_documented'] ?? false) !== true) {
            $warnings[] = 'thesis_missing';
            $blocks[] = 'document_thesis_first';
        }
        if (($proposal['risk_research_completed'] ?? false) !== true) {
            $warnings[] = 'risk_research_missing';
            $blocks[] = 'complete_risk_research';
        }
        if (($proposal['near_recent_high'] ?? false) === true) {
            $warnings[] = 'near_recent_high_not_necessarily_overvalued';
        }
        if (($proposal['social_hype_trigger'] ?? false) === true) {
            $warnings[] = 'social_hype_influence';
        }
        if ($proposal['portfolio_value_cents'] === 0 ||
            $proposal['position_value_after_cents'] * 10000 >
                $proposal['portfolio_value_cents'] * $limit) {
            $blocks[] = 'position_concentration_limit';
        }
        return [
            'status' => $blocks === [] ? 'ready_for_approval_review' : 'blocked',
            'blocking_reasons' => $blocks,
            'warnings' => $warnings,
            'requires_explicit_order_approval' => true,
            'order_submitted' => false,
        ];
    }

    private function date(string $value): DateTimeImmutable
    {
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        if (!$parsed || $parsed->format('Y-m-d') !== $value) {
            throw new InvalidArgumentException('Invalid date');
        }
        return $parsed;
    }
}
