<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\FinancialPlanning\Contributions\ContributionPlanService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ContributionPlanServiceTest extends TestCase
{
    private function scope(): array
    {
        return [42, 'synthetic_plan', 3, '2044-02', 'EUR', 2];
    }

    private function slots(): array
    {
        return [
            ['slot_id' => 'later', 'due_on' => '2044-02-29', 'planned_minor' => '9007199254740993'],
            ['slot_id' => 'earlier', 'due_on' => '2044-02-02', 'planned_minor' => '17'],
        ];
    }

    private function row(string $slot = 'earlier', ?string $recorded = '0', ?string $confirmed = '0', array $overrides = []): array
    {
        return array_replace(['scope' => $this->scope(), 'schedule_digest' => hash('sha256', json_encode([$this->scope(), array_reverse($this->slots())], JSON_THROW_ON_ERROR)),
            'slot_id' => $slot, 'as_of' => '2044-02-15',
            'recorded_minor' => $recorded, 'confirmed_minor' => $confirmed, 'evidence_digest' => hash('sha256', $slot)], $overrides);
    }

    private function budget(array $overrides = []): array
    {
        return array_replace(['scope' => $this->scope(), 'as_of' => '2044-02-15', 'cap_minor' => '91',
            'committed_extra_minor' => '20', 'liquid_minor' => '100', 'protected_reserve_minor' => '30',
            'other_reserved_minor' => '15'], $overrides);
    }

    private function inspect(array $rows = [], ?array $slots = null, ?array $budget = null): array
    {
        return (new ContributionPlanService())->inspect(42, 'synthetic_plan', 3, '2044-02', '2044-02-15',
            'EUR', 2, $slots ?? $this->slots(), $rows, $budget ?? $this->budget());
    }

    public function test_schedule_is_ordered_and_unknown_is_not_overdue_or_zero(): void
    {
        $unknown = $this->inspect();
        self::assertSame(['earlier', 'later'], array_column($unknown['occurrences'], 'slot_id'));
        self::assertSame('past_due_date', $unknown['occurrences'][0]['calendar_status']);
        self::assertSame('unknown', $unknown['occurrences'][0]['confirmation_status']);
        self::assertNull($unknown['declared_confirmed_minor']);
        self::assertSame('2044-02-29', $unknown['next_due_candidate']);
        $partial = $this->inspect([$this->row()]);
        self::assertSame('declared_overdue', $partial['occurrences'][0]['confirmation_status']);
        self::assertSame('0', $partial['occurrences'][0]['declared_confirmed_minor']);
        self::assertNull($partial['declared_confirmed_minor']);
        self::assertSame('9007199254741010', $partial['planned_minor']);
        self::assertSame($unknown['schedule_digest'], $this->inspect(slots: array_reverse($this->slots()))['schedule_digest']);
        $reorderedFields = array_map(static fn (array $slot): array => array_reverse($slot, true), $this->slots());
        self::assertSame($unknown['schedule_digest'], $this->inspect(slots: $reorderedFields)['schedule_digest']);
    }

    public function test_recorded_and_confirmed_totals_remain_separate_and_unqualified(): void
    {
        $result = $this->inspect([$this->row(recorded: '17', confirmed: '7'), $this->row('later', '9007199254740993', '0')]);
        self::assertSame('9007199254741010', $result['declared_recorded_minor']);
        self::assertSame('7', $result['declared_confirmed_minor']);
        self::assertSame('declared_overdue', $result['occurrences'][0]['confirmation_status']);
        self::assertNull($result['actual_total_minor']);
        self::assertFalse($result['qualified']);
        self::assertFalse($result['action_authority']);
        self::assertNull($this->inspect(slots: [])['declared_confirmed_minor']);
    }

    public function test_budget_reserve_and_missing_inputs_never_authorize_an_extra(): void
    {
        $base = $this->inspect()['budget'];
        self::assertSame('71', $base['declared_remaining_minor']);
        self::assertSame('55', $base['declared_unreserved_minor']);
        self::assertSame('55', $base['diagnostic_ceiling_minor']);
        self::assertNull($base['proposed_extra_minor']);
        $breach = $this->inspect(budget: $this->budget(['liquid_minor' => '10', 'committed_extra_minor' => '95']))['budget'];
        self::assertSame('-4', $breach['declared_remaining_minor']);
        self::assertSame('-35', $breach['declared_unreserved_minor']);
        self::assertSame('0', $breach['diagnostic_ceiling_minor']);
        self::assertSame('breached', $breach['reserve_status']);
        self::assertSame('exceeded', $breach['budget_status']);
        $unknown = $this->inspect(budget: $this->budget(['other_reserved_minor' => null]))['budget'];
        self::assertNull($unknown['diagnostic_ceiling_minor']);
        self::assertNull($unknown['proposed_extra_minor']);
    }

    public function test_invalid_scope_duplicates_dates_and_amounts_fail_closed(): void
    {
        $cases = [
            [[$this->row(), $this->row()], null, null],
            [[$this->row(overrides: ['scope' => [43, 'synthetic_plan', 3, '2044-02', 'EUR', 2]])], null, null],
            [[$this->row(overrides: ['as_of' => '2044-02-16'])], null, null],
            [[$this->row(overrides: ['schedule_digest' => str_repeat('b', 64)])], null, null],
            [[$this->row()], [array_replace($this->slots()[0], ['planned_minor' => '8']), $this->slots()[1]], null],
            [[$this->row(), $this->row('later', overrides: ['evidence_digest' => hash('sha256', 'earlier')])], null, null],
            [[], [$this->slots()[0], $this->slots()[0]], null],
            [[], [array_replace($this->slots()[0], ['due_on' => '2044-02-30'])], null],
            [[], [array_replace($this->slots()[0], ['planned_minor' => '1.2'])], null],
            [[], null, $this->budget(['committed_extra_minor' => -1])],
        ];
        foreach ($cases as [$rows, $slots, $budget]) {
            try {
                $this->inspect($rows, $slots, $budget);
                self::fail('Invalid contribution input accepted.');
            } catch (InvalidArgumentException $exception) {
                self::assertStringContainsString('contribution', $exception->getMessage());
            }
        }
    }

    public function test_maximum_schedule_exact_totals_and_partial_observations_are_distinct(): void
    {
        $slots = [];
        for ($i = 0; $i < 128; $i++) {
            $slots[] = ['slot_id' => sprintf('slot_%03d', $i), 'due_on' => '2044-02-20',
                'planned_minor' => '9999999999999999'];
        }
        // Literal independent decimal oracle: 128 * (10^16 - 1).
        $total = '1279999999999999872';
        $expectedDigest = hash('sha256', json_encode([$this->scope(), $slots], JSON_THROW_ON_ERROR));
        $rows = [];
        foreach ($slots as $slot) {
            $rows[] = $this->row($slot['slot_id'], '9999999999999999', '9999999999999999',
                ['schedule_digest' => $expectedDigest]);
        }
        $result = $this->inspect(array_reverse($rows), array_reverse($slots));
        self::assertSame('held', $result['status']);
        self::assertSame(array_fill(0, 128, false), array_column($result['occurrences'], 'actual_status_verified'));
        self::assertSame('held_market_frequency_and_authority_unproven', $result['budget']['eligibility_status']);
        self::assertSame($expectedDigest, $result['schedule_digest']);
        self::assertSame(array_column($slots, 'slot_id'), array_column($result['occurrences'], 'slot_id'));
        self::assertSame($total, $result['planned_minor']);
        self::assertSame($total, $result['declared_recorded_minor']);
        self::assertSame($total, $result['declared_confirmed_minor']);
        self::assertSame(128, $result['recorded_observation_count']);
        self::assertSame(128, $result['confirmed_observation_count']);
        self::assertNull($result['next_due_candidate']);
        self::assertNull($result['actual_total_minor']);
        self::assertFalse($result['qualified']);
        self::assertFalse($result['action_authority']);

        $rows[127]['recorded_minor'] = null;
        $partial = $this->inspect($rows, $slots);
        self::assertNull($partial['declared_recorded_minor']);
        self::assertSame(127, $partial['recorded_observation_count']);
        self::assertSame($total, $partial['declared_confirmed_minor']);
        self::assertSame(128, $partial['confirmed_observation_count']);
        self::assertNull($partial['actual_total_minor']);

        $rows[127]['recorded_minor'] = '0';
        $rows[127]['confirmed_minor'] = null;
        $partial = $this->inspect($rows, $slots);
        self::assertSame('1269999999999999873', $partial['declared_recorded_minor']);
        self::assertSame(128, $partial['recorded_observation_count']);
        self::assertNull($partial['declared_confirmed_minor']);
        self::assertSame(127, $partial['confirmed_observation_count']);
        self::assertSame('unknown', $partial['occurrences'][127]['confirmation_status']);
        self::assertSame('2044-02-20', $partial['next_due_candidate']);

        $slots[] = ['slot_id' => 'overflow', 'due_on' => '2044-02-20', 'planned_minor' => '1'];
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid contribution plan scope.');
        $this->inspect(slots: $slots);
    }

    public function test_budget_literal_extremes_preserve_deficits_and_never_grant_authority(): void
    {
        $max = '9999999999999999';
        $cases = [
            // cap, commitments, liquid, reserve, other, remaining, free, ceiling, budget state, reserve state
            [null, '0', $max, '0', '0', null, $max, null, 'unknown', 'declared_covered'],
            ['0', $max, '0', $max, $max, '-9999999999999999', '-19999999999999998', '0', 'exceeded', 'breached'],
            [$max, '0', $max, '0', '0', $max, $max, $max, 'declared_remaining', 'declared_covered'],
            [$max, $max, $max, $max, '0', '0', '0', '0', 'exhausted', 'declared_covered'],
            [$max, '0', $max, null, '0', $max, null, null, 'declared_remaining', 'unknown'],
            [$max, null, '0', '1', '0', null, '-1', null, 'unknown', 'breached'],
        ];
        foreach ($cases as [$cap, $committed, $liquid, $reserve, $other, $remaining, $free, $ceiling, $budgetState, $reserveState]) {
            $result = $this->inspect(budget: $this->budget([
                'cap_minor' => $cap, 'committed_extra_minor' => $committed, 'liquid_minor' => $liquid,
                'protected_reserve_minor' => $reserve, 'other_reserved_minor' => $other,
            ]));
            self::assertSame($remaining, $result['budget']['declared_remaining_minor']);
            self::assertSame($free, $result['budget']['declared_unreserved_minor']);
            self::assertSame($ceiling, $result['budget']['diagnostic_ceiling_minor']);
            self::assertSame('held', $result['status']);
            self::assertSame([false, false], array_column($result['occurrences'], 'actual_status_verified'));
            self::assertSame('held_market_frequency_and_authority_unproven', $result['budget']['eligibility_status']);
            self::assertSame($budgetState, $result['budget']['budget_status']);
            self::assertSame($reserveState, $result['budget']['reserve_status']);
            self::assertNull($result['budget']['proposed_extra_minor']);
            self::assertFalse($result['provenance_verified']);
            self::assertFalse($result['owned_resources_verified']);
            self::assertFalse($result['qualified']);
            self::assertFalse($result['action_authority']);
        }
    }
}
